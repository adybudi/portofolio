import { PDFDocument, StandardFonts, degrees, rgb } from 'pdf-lib';
import { getDocument, GlobalWorkerOptions } from 'pdfjs-dist';
import pdfWorkerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
import { bindDropzone, downloadBlob, formatBytes, sanitizeFilename, setStatus } from './shared.js';

GlobalWorkerOptions.workerSrc = pdfWorkerUrl;

const MAX_FILE_BYTES = 100 * 1024 * 1024;
const MAX_PAGES = 500;
const MAX_IMAGE_BYTES = 10 * 1024 * 1024;
const MM_TO_PT = 72 / 25.4;
const MAX_TILES = 200;

const FONT_CSS = {
    Helvetica: 'Helvetica, Arial, sans-serif',
    TimesRoman: 'Times New Roman, Times, serif',
    Courier: 'Courier New, Courier, monospace',
};

export function init() {
    const root = document.querySelector('[data-tool="pdf-watermark"]');

    if (!root) {
        return;
    }

    const input = root.querySelector('#pw-input');
    const dropzone = root.querySelector('#pw-dropzone');
    const status = root.querySelector('#pw-status');
    const loader = root.querySelector('#pw-loader');
    const loaderText = root.querySelector('#pw-loader-text');
    const loaderBar = root.querySelector('#pw-loader-bar');
    const workspace = root.querySelector('#pw-workspace');
    const summary = root.querySelector('#pw-summary');
    const fileName = root.querySelector('#pw-file-name');
    const previewPage = root.querySelector('#pw-preview-page');
    const previewCanvas = root.querySelector('#pw-preview');
    const applyButton = root.querySelector('#pw-apply');
    const exportStatus = root.querySelector('#pw-export-status');

    const tabNumbers = root.querySelector('#pw-tab-numbers');
    const tabWatermark = root.querySelector('#pw-tab-watermark');
    const panelNumbers = root.querySelector('#pw-panel-numbers');
    const panelWatermark = root.querySelector('#pw-panel-watermark');

    const numberPreset = root.querySelector('#pw-number-preset');
    const numberCustomWrap = root.querySelector('#pw-number-custom-wrap');
    const numberTemplate = root.querySelector('#pw-number-template');
    const numberPosition = root.querySelector('#pw-number-position');
    const numberFont = root.querySelector('#pw-number-font');
    const numberSize = root.querySelector('#pw-number-size');
    const numberColor = root.querySelector('#pw-number-color');
    const numberMargin = root.querySelector('#pw-number-margin');
    const numberOpacity = root.querySelector('#pw-number-opacity');
    const numberOpacityValue = root.querySelector('#pw-number-opacity-value');
    const numberStart = root.querySelector('#pw-number-start');
    const numberRange = root.querySelector('#pw-number-range');
    const numberSkip = root.querySelector('#pw-number-skip');

    const watermarkType = root.querySelector('#pw-watermark-type');
    const watermarkTextWrap = root.querySelector('#pw-watermark-text-wrap');
    const watermarkImageWrap = root.querySelector('#pw-watermark-image-wrap');
    const watermarkText = root.querySelector('#pw-watermark-text');
    const watermarkSize = root.querySelector('#pw-watermark-size');
    const watermarkColor = root.querySelector('#pw-watermark-color');
    const watermarkImageInput = root.querySelector('#pw-watermark-image');
    const watermarkScale = root.querySelector('#pw-watermark-scale');
    const watermarkLayout = root.querySelector('#pw-watermark-layout');
    const watermarkRotation = root.querySelector('#pw-watermark-rotation');
    const watermarkOpacity = root.querySelector('#pw-watermark-opacity');
    const watermarkOpacityValue = root.querySelector('#pw-watermark-opacity-value');
    const watermarkGap = root.querySelector('#pw-watermark-gap');
    const watermarkRange = root.querySelector('#pw-watermark-range');

    const state = {
        file: null,
        bytes: null,
        pdfDoc: null,
        pdfjsDoc: null,
        pageCount: 0,
        pageIndex: 0,
        activeTab: 'numbers',
        image: null,
        imageUrl: null,
        busy: false,
        loadToken: 0,
        previewToken: 0,
    };

    const setMainStatus = (message, value = 'info') => setStatus(status, message, value);
    const setExport = (message, value = 'info') => setStatus(exportStatus, message, value);

    const setLoader = (active, message = '') => {
        loader.classList.toggle('hidden', !active);

        if (message) {
            loaderText.textContent = message;
        }
    };

    const setProgress = (value) => {
        const percent = Math.max(0, Math.min(100, Math.round(value)));
        loaderBar.style.width = `${percent}%`;
        loaderBar.parentElement.setAttribute('aria-valuenow', String(percent));
    };

    const hexToRgb = (hex) => {
        const value = String(hex || '#000000').replace('#', '');
        const normalized = value.length === 3 ? value.split('').map((char) => char + char).join('') : value.padEnd(6, '0').slice(0, 6);

        return rgb(
            parseInt(normalized.slice(0, 2), 16) / 255,
            parseInt(normalized.slice(2, 4), 16) / 255,
            parseInt(normalized.slice(4, 6), 16) / 255
        );
    };

    const parseRange = (raw, pageCount) => {
        const value = String(raw || '').trim();

        if (!value) {
            return { pages: null, error: '' };
        }

        const pages = new Set();
        const tokens = value.split(',').map((token) => token.trim()).filter(Boolean);

        for (const token of tokens) {
            const match = token.match(/^(\d+)(?:\s*-\s*(\d+))?$/);

            if (!match) {
                return { pages: null, error: `Format "${token}" tidak valid. Gunakan contoh 1-3, 5, 8-10.` };
            }

            const start = Number(match[1]);
            const end = Number(match[2] || match[1]);

            if (start < 1 || end > pageCount || start > end) {
                return { pages: null, error: `Range "${token}" di luar 1–${pageCount}.` };
            }

            for (let number = start; number <= end; number += 1) {
                pages.add(number);
            }
        }

        return { pages, error: '' };
    };

    const isTargetPage = (pageIndex, range) => {
        if (!range.pages) {
            return true;
        }

        return range.pages.has(pageIndex + 1);
    };

    const pageNumberTemplate = () => {
        if (numberPreset.value === 'custom') {
            return numberTemplate.value || '{page}';
        }

        return numberPreset.value;
    };

    const pageNumberText = (pageIndex) => {
        const base = sanitizeFilename((state.file?.name || 'dokumen').replace(/\.pdf$/i, ''), 'dokumen');
        const date = new Date().toISOString().slice(0, 10);
        const displayNumber = Math.max(0, Number(numberStart.value) || 1) + pageIndex;

        return pageNumberTemplate()
            .replaceAll('{page}', String(displayNumber))
            .replaceAll('{total}', String(state.pageCount))
            .replaceAll('{filename}', base)
            .replaceAll('{date}', date);
    };

    const renderPreview = async () => {
        if (!state.pdfjsDoc || !previewCanvas) {
            return;
        }

        const token = ++state.previewToken;
        const pageNumber = state.pageIndex + 1;

        try {
            const page = await state.pdfjsDoc.getPage(pageNumber);

            if (token !== state.previewToken) {
                return;
            }

            const viewport = page.getViewport({ scale: 1 });
            const outputScale = Math.min(1.5, 1000 / viewport.width);
            const renderViewport = page.getViewport({ scale: outputScale });
            const context = previewCanvas.getContext('2d');

            previewCanvas.width = Math.ceil(renderViewport.width);
            previewCanvas.height = Math.ceil(renderViewport.height);
            previewCanvas.style.width = `${Math.min(renderViewport.width, 760)}px`;
            previewCanvas.style.height = 'auto';
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, previewCanvas.width, previewCanvas.height);

            await page.render({ canvasContext: context, viewport: renderViewport }).promise;

            if (token !== state.previewToken) {
                return;
            }

            const scale = previewCanvas.width / viewport.width;
            if (state.activeTab === 'numbers') {
                const range = parseRange(numberRange.value, state.pageCount);

                if (!range.error && isTargetPage(state.pageIndex, range) && !(numberSkip.checked && state.pageIndex === 0)) {
                    drawNumberPreview(context, scale, viewport.width, viewport.height);
                }
            } else {
                const range = parseRange(watermarkRange.value, state.pageCount);

                if (!range.error && isTargetPage(state.pageIndex, range)) {
                    await drawWatermarkPreview(context, scale, viewport.width, viewport.height);
                }
            }

            page.cleanup();
        } catch (error) {
            console.error(error);
        }
    };

    const drawNumberPreview = (context, scale, pageWidth, pageHeight) => {
        const template = pageNumberText(state.pageIndex);
        const size = Math.max(6, Number(numberSize.value) || 10);
        const margin = Math.max(0, Number(numberMargin.value) || 0) * MM_TO_PT;
        const fontName = numberFont.value || 'Helvetica';
        const position = numberPosition.value || 'bottom-center';

        context.save();
        context.globalAlpha = Math.min(1, Math.max(0.1, Number(numberOpacity.value) || 1));
        context.fillStyle = numberColor.value || '#333333';
        context.font = `${size * scale}px ${FONT_CSS[fontName] || FONT_CSS.Helvetica}`;
        context.textBaseline = 'alphabetic';

        const textWidth = context.measureText(template).width;
        const x = position.endsWith('left')
            ? margin * scale
            : position.endsWith('right')
                ? (pageWidth - margin) * scale - textWidth
                : ((pageWidth * scale) - textWidth) / 2;
        const y = position.startsWith('top')
            ? (pageHeight - margin) * scale - size * scale
            : (pageHeight - margin) * scale;

        context.fillText(template, x, y);
        context.restore();
    };

    const drawWatermarkPreview = async (context, scale, pageWidth, pageHeight) => {
        const opacity = Math.min(1, Math.max(0.05, Number(watermarkOpacity.value) || 0.25));
        const rotation = (Number(watermarkRotation.value) || 0) * (Math.PI / 180);
        const layout = watermarkLayout.value;
        const gap = Math.max(20, Number(watermarkGap.value) || 80);

        context.save();
        context.globalAlpha = opacity;

        if (watermarkType.value === 'image' && state.image) {
            const width = (pageWidth * Math.min(100, Math.max(5, Number(watermarkScale.value) || 40))) / 100;
            const height = (state.image.height / state.image.width) * width;

            if (layout === 'tile') {
                let count = 0;
                for (let y = gap / 2; y < pageHeight && count < MAX_TILES; y += height + gap) {
                    for (let x = gap / 2; x < pageWidth && count < MAX_TILES; x += width + gap) {
                        drawImageCentered(context, state.image, x * scale, (pageHeight - y) * scale, width * scale, height * scale, rotation);
                        count += 1;
                    }
                }
            } else {
                drawImageCentered(context, state.image, (pageWidth / 2) * scale, (pageHeight / 2) * scale, width * scale, height * scale, rotation);
            }
        } else {
            const text = watermarkText.value || 'WATERMARK';
            const size = Math.max(8, Number(watermarkSize.value) || 48);
            const fontName = 'Helvetica';
            const font = `${size * scale}px ${FONT_CSS[fontName]}`;

            context.font = font;
            context.fillStyle = watermarkColor.value || '#999999';
            const textWidth = context.measureText(text).width;

            if (layout === 'tile') {
                const stepX = textWidth + gap * scale;
                const stepY = size * scale + gap * scale;
                let count = 0;

                for (let y = gap * scale; y < pageHeight * scale && count < MAX_TILES; y += stepY) {
                    for (let x = gap * scale; x < pageWidth * scale && count < MAX_TILES; x += stepX) {
                        context.save();
                        context.translate(x, y);
                        context.rotate(rotation);
                        context.fillText(text, 0, 0);
                        context.restore();
                        count += 1;
                    }
                }
            } else {
                context.save();
                context.translate((pageWidth / 2) * scale, (pageHeight / 2) * scale);
                context.rotate(rotation);
                context.fillText(text, -textWidth / 2, (size * scale) / 2);
                context.restore();
            }
        }

        context.restore();
    };

    const drawImageCentered = (context, image, x, y, width, height, rotation) => {
        context.save();
        context.translate(x, y);
        context.rotate(rotation);
        context.drawImage(image, -width / 2, -height / 2, width, height);
        context.restore();
    };

    const populatePages = () => {
        previewPage.replaceChildren();

        for (let index = 0; index < state.pageCount; index += 1) {
            const option = document.createElement('option');
            option.value = String(index);
            option.textContent = `Halaman ${index + 1}`;
            previewPage.appendChild(option);
        }

        previewPage.value = String(state.pageIndex);
    };

    const clearState = () => {
        if (state.pdfjsDoc) {
            state.pdfjsDoc.destroy().catch(() => {});
        }

        if (state.imageUrl) {
            URL.revokeObjectURL(state.imageUrl);
        }

        state.file = null;
        state.bytes = null;
        state.pdfDoc = null;
        state.pdfjsDoc = null;
        state.pageCount = 0;
        state.pageIndex = 0;
        state.image = null;
        state.imageUrl = null;
        workspace.classList.add('hidden');
        loader.classList.add('hidden');
        previewPage.replaceChildren();
        summary.textContent = 'Belum ada file.';
        fileName.textContent = '';
        setProgress(0);
        setMainStatus('', 'info');
        setExport('', 'info');
    };

    const loadPdf = async (file) => {
        if (!file || state.busy) {
            return;
        }

        if (!/\.pdf$/i.test(file.name) || (file.type && file.type !== 'application/pdf')) {
            setMainStatus('File harus berformat PDF.', 'error');
            return;
        }

        if (file.size > MAX_FILE_BYTES) {
            setMainStatus(`Ukuran PDF maksimal ${formatBytes(MAX_FILE_BYTES)}.`, 'error');
            return;
        }

        const token = ++state.loadToken;
        setLoader(true, 'Membaca PDF...');
        setProgress(3);
        setMainStatus('', 'info');

        let nextDoc = null;
        let nextPdfjs = null;

        try {
            const bytes = await file.arrayBuffer();

            if (new TextDecoder().decode(bytes.slice(0, 5)) !== '%PDF-') {
                throw new Error('File bukan PDF yang valid.');
            }

            nextDoc = await PDFDocument.load(bytes, { ignoreEncryption: false });
            nextPdfjs = await getDocument({ data: bytes.slice(0) }).promise;

            if (nextPdfjs.numPages > MAX_PAGES) {
                throw new Error(`Maksimal ${MAX_PAGES} halaman per file.`);
            }

            if (token !== state.loadToken) {
                throw new Error('Pemuatan dibatalkan.');
            }

            clearState();
            state.file = file;
            state.bytes = bytes;
            state.pdfDoc = nextDoc;
            state.pdfjsDoc = nextPdfjs;
            state.pageCount = nextPdfjs.numPages;
            nextDoc = null;
            nextPdfjs = null;

            fileName.textContent = file.name;
            summary.textContent = `${state.pageCount} halaman · ${formatBytes(file.size)}`;
            workspace.classList.remove('hidden');
            setLoader(false);
            setProgress(100);
            populatePages();
            setMainStatus(`PDF siap: ${state.pageCount} halaman.`, 'success');
            await renderPreview();
        } catch (error) {
            console.error(error);

            if (nextPdfjs) {
                nextPdfjs.destroy().catch(() => {});
            }

            setLoader(false);
            setProgress(0);
            setMainStatus(error?.message || 'Gagal membaca PDF. Pastikan file valid dan tidak terenkripsi.', 'error');
        }
    };

    const setTab = (tab) => {
        state.activeTab = tab;
        const numbers = tab === 'numbers';

        panelNumbers.classList.toggle('hidden', !numbers);
        panelWatermark.classList.toggle('hidden', numbers);
        tabNumbers.classList.toggle('is-active', numbers);
        tabWatermark.classList.toggle('is-active', !numbers);
        tabNumbers.setAttribute('aria-selected', String(numbers));
        tabWatermark.setAttribute('aria-selected', String(!numbers));
        renderPreview();
    };

    const apply = async () => {
        if (!state.bytes || state.busy) {
            return;
        }

        const range = parseRange(state.activeTab === 'numbers' ? numberRange.value : watermarkRange.value, state.pageCount);

        if (range.error) {
            setExport(range.error, 'error');
            return;
        }

        if (state.activeTab === 'watermark' && watermarkType.value === 'image' && !state.image) {
            setExport('Upload gambar watermark terlebih dahulu.', 'error');
            return;
        }

        state.busy = true;
        applyButton.disabled = true;
        applyButton.textContent = 'Memproses...';
        setExport('Menerapkan perubahan...', 'info');
        setProgress(10);

        try {
            const doc = await PDFDocument.load(state.bytes, { ignoreEncryption: false });
            const pages = doc.getPages();
            const base = sanitizeFilename((state.file?.name || 'dokumen').replace(/\.pdf$/i, ''), 'dokumen');

            if (state.activeTab === 'numbers') {
                const fontName = numberFont.value || 'Helvetica';
                const font = await doc.embedFont(StandardFonts[fontName] || StandardFonts.Helvetica);
                const size = Math.max(6, Math.min(48, Number(numberSize.value) || 10));
                const margin = Math.max(0, Number(numberMargin.value) || 0) * MM_TO_PT;
                const opacity = Math.min(1, Math.max(0.1, Number(numberOpacity.value) || 1));
                const color = hexToRgb(numberColor.value);
                const position = numberPosition.value || 'bottom-center';
                const template = pageNumberTemplate();

                pages.forEach((pdfPage, index) => {
                    if (!isTargetPage(index, range) || (numberSkip.checked && index === 0)) {
                        return;
                    }

                    const { width, height } = pdfPage.getSize();
                    const text = template
                        .replaceAll('{page}', String(Math.max(0, Number(numberStart.value) || 1) + index))
                        .replaceAll('{total}', String(state.pageCount))
                        .replaceAll('{filename}', base)
                        .replaceAll('{date}', new Date().toISOString().slice(0, 10));
                    const textWidth = font.widthOfTextAtSize(text, size);
                    const x = position.endsWith('left')
                        ? margin
                        : position.endsWith('right')
                            ? width - margin - textWidth
                            : (width - textWidth) / 2;
                    const y = position.startsWith('top') ? height - margin - size : margin;

                    pdfPage.drawText(text, { x, y, size, font, color, opacity });
                    setProgress(10 + ((index + 1) / pages.length) * 70);
                });

                const bytes = await doc.save();
                downloadBlob(new Blob([bytes], { type: 'application/pdf' }), `${base}-numbered.pdf`);
            } else {
                const opacity = Math.min(1, Math.max(0.05, Number(watermarkOpacity.value) || 0.25));
                const rotation = degrees(Number(watermarkRotation.value) || 0);
                const layout = watermarkLayout.value;
                const gap = Math.max(20, Number(watermarkGap.value) || 80);
                const targets = pages.filter((page, index) => isTargetPage(index, range));
                let image = null;

                if (watermarkType.value === 'image') {
                    image = state.imageType === 'image/png'
                        ? await doc.embedPng(state.imageBytes)
                        : await doc.embedJpg(state.imageBytes);
                }

                if (watermarkType.value === 'text') {
                    const font = await doc.embedFont(StandardFonts.Helvetica);
                    const text = watermarkText.value || 'WATERMARK';
                    const size = Math.max(8, Number(watermarkSize.value) || 48);
                    const color = hexToRgb(watermarkColor.value);
                    const textWidth = font.widthOfTextAtSize(text, size);

                    targets.forEach((pdfPage, index) => {
                        const { width, height } = pdfPage.getSize();

                        if (layout === 'tile') {
                            const stepX = textWidth + gap;
                            const stepY = size + gap;
                            let count = 0;

                            for (let y = gap; y < height && count < MAX_TILES; y += stepY) {
                                for (let x = gap; x < width && count < MAX_TILES; x += stepX) {
                                    pdfPage.drawText(text, { x, y, size, font, color, opacity, rotate: rotation });
                                    count += 1;
                                }
                            }
                        } else {
                            pdfPage.drawText(text, {
                                x: (width - textWidth) / 2,
                                y: (height - size) / 2,
                                size,
                                font,
                                color,
                                opacity,
                                rotate: rotation,
                            });
                        }

                        setProgress(10 + ((index + 1) / Math.max(1, targets.length)) * 70);
                    });
                } else if (image) {
                    const scale = Math.min(100, Math.max(5, Number(watermarkScale.value) || 40)) / 100;

                    targets.forEach((pdfPage, index) => {
                        const { width, height } = pdfPage.getSize();
                        const drawWidth = width * scale;
                        const drawHeight = (image.height / image.width) * drawWidth;

                        if (layout === 'tile') {
                            let count = 0;
                            for (let y = gap; y < height && count < MAX_TILES; y += drawHeight + gap) {
                                for (let x = gap; x < width && count < MAX_TILES; x += drawWidth + gap) {
                                    pdfPage.drawImage(image, { x, y, width: drawWidth, height: drawHeight, opacity, rotate: rotation });
                                    count += 1;
                                }
                            }
                        } else {
                            pdfPage.drawImage(image, {
                                x: (width - drawWidth) / 2,
                                y: (height - drawHeight) / 2,
                                width: drawWidth,
                                height: drawHeight,
                                opacity,
                                rotate: rotation,
                            });
                        }

                        setProgress(10 + ((index + 1) / Math.max(1, targets.length)) * 70);
                    });
                }

                const bytes = await doc.save();
                downloadBlob(new Blob([bytes], { type: 'application/pdf' }), `${base}-watermark.pdf`);
            }

            setProgress(100);
            setExport('PDF berhasil dibuat.', 'success');
        } catch (error) {
            console.error(error);
            setExport(error?.message || 'Gagal membuat PDF.', 'error');
        } finally {
            state.busy = false;
            applyButton.disabled = false;
            applyButton.textContent = 'Terapkan & Unduh PDF';
            setProgress(0);
        }
    };

    numberOpacity?.addEventListener('input', () => {
        numberOpacityValue.textContent = numberOpacity.value;
        renderPreview();
    });

    watermarkOpacity?.addEventListener('input', () => {
        watermarkOpacityValue.textContent = watermarkOpacity.value;
        renderPreview();
    });

    numberPreset.addEventListener('change', () => {
        numberCustomWrap.classList.toggle('hidden', numberPreset.value !== 'custom');
        renderPreview();
    });

    watermarkType.addEventListener('change', () => {
        const isImage = watermarkType.value === 'image';
        watermarkTextWrap.classList.toggle('hidden', isImage);
        watermarkImageWrap.classList.toggle('hidden', !isImage);
        renderPreview();
    });

    watermarkImageInput.addEventListener('change', async () => {
        const file = watermarkImageInput.files?.[0];

        if (!file) {
            return;
        }

        if (!['image/png', 'image/jpeg'].includes(file.type) || file.size > MAX_IMAGE_BYTES) {
            setExport('Gambar harus PNG/JPG maksimal 10 MB.', 'error');
            watermarkImageInput.value = '';
            return;
        }

        const url = URL.createObjectURL(file);
        const image = new Image();
        image.src = url;

        try {
            await image.decode();
        } catch (error) {
            URL.revokeObjectURL(url);
            setExport('Gambar watermark tidak valid.', 'error');
            return;
        }

        if (state.imageUrl) {
            URL.revokeObjectURL(state.imageUrl);
        }

        state.image = image;
        state.imageBytes = await file.arrayBuffer();
        state.imageType = file.type;
        state.imageUrl = url;
        setExport('Gambar watermark siap.', 'success');
        renderPreview();
    });

    previewPage.addEventListener('change', () => {
        state.pageIndex = Number(previewPage.value) || 0;
        renderPreview();
    });

    tabNumbers.addEventListener('click', () => setTab('numbers'));
    tabWatermark.addEventListener('click', () => setTab('watermark'));
    applyButton.addEventListener('click', apply);

    [
        numberTemplate, numberPosition, numberFont, numberSize, numberColor, numberMargin,
        numberStart, numberRange, numberSkip, watermarkText, watermarkSize, watermarkColor,
        watermarkScale, watermarkLayout, watermarkRotation, watermarkGap, watermarkRange,
    ].forEach((control) => {
        control?.addEventListener('input', () => window.setTimeout(renderPreview, 150));
        control?.addEventListener('change', () => window.setTimeout(renderPreview, 150));
    });

    bindDropzone(dropzone, input, (files) => loadPdf(files[0]));
}
