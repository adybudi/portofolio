import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.css';
import JSZip from 'jszip';
import { PDFDocument } from 'pdf-lib';
import { getDocument, GlobalWorkerOptions } from 'pdfjs-dist';
import pdfWorkerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
import {
    bindDropzone,
    downloadBlob,
    formatBytes,
    sanitizeFilename,
    setStatus,
} from './shared';
import { applyScanFilter } from './scanner-filters.js';

GlobalWorkerOptions.workerSrc = pdfWorkerUrl;

const EMU_PER_PX = 9525;
const PDF_CSS_SCALE = 96 / 72;

const FILTER_PREVIEW_CSS = {
    original: 'none',
    auto: 'brightness(1.08) contrast(1.12)',
    lighten: 'brightness(1.18) contrast(1.05)',
    magic: 'saturate(1.35) contrast(1.1) brightness(1.03)',
    grayscale: 'grayscale(1) contrast(1.08) brightness(1.03)',
    bw: 'grayscale(1) contrast(1.35) brightness(1.05)',
    enhance: 'contrast(1.18) brightness(1.03)',
    noshadow: 'grayscale(1) contrast(1.2) brightness(1.05)',
};

export function init() {
    const tool = document.querySelector('[data-tool="set-image-on-docx"]');

    if (!tool) {
        return;
    }

    const docDropzone = tool.querySelector('#sid-doc-dropzone');
    const docInput = tool.querySelector('#sid-doc-input');
    const docStatus = tool.querySelector('#sid-doc-status');
    const previewWrap = tool.querySelector('#sid-preview-wrap');
    const preview = tool.querySelector('#sid-preview');
    const pageCount = tool.querySelector('#sid-page-count');
    const previewLabel = tool.querySelector('#sid-preview-label');
    const convertLoader = tool.querySelector('#sid-convert-loader');
    const convertMessage = tool.querySelector('#sid-convert-message');
    const previewMode = tool.dataset.docxPreviewMode || 'browser';
    const previewUrl = tool.dataset.docxPreviewUrl || '/tools/set-image-on-docx/render';
    const repairUrl = tool.dataset.docxRepairUrl || '/tools/set-image-on-docx/repair';

    const imageDropzone = tool.querySelector('#sid-image-dropzone');
    const imageInput = tool.querySelector('#sid-image-input');
    const imageStatus = tool.querySelector('#sid-image-status');
    const editor = tool.querySelector('#sid-editor');
    const cropImage = tool.querySelector('#sid-crop-image');
    const filterSelect = tool.querySelector('#sid-filter');
    const layerSelect = tool.querySelector('#sid-layer');
    const pageSelect = tool.querySelector('#sid-page');
    const applyButton = tool.querySelector('#sid-apply-image');

    const actions = tool.querySelector('#sid-actions');
    const overlayCount = tool.querySelector('#sid-overlay-count');
    const exportDocxButton = tool.querySelector('#sid-export-docx');
    const downloadPdfButton = tool.querySelector('#sid-download-pdf');
    const printButton = tool.querySelector('#sid-print');
    const clearOverlaysButton = tool.querySelector('#sid-clear-overlays');
    const transparentBg = tool.querySelector('#sid-transparent-bg');

    let docxFile = null;
    let docxBuffer = null;
    let pdfDocument = null;
    let pdfBytes = null;
    let fallbackMode = false;
    let docxRepaired = false;
    let docxRepairHeadings = [];
    let pages = [];
    let loadSequence = 0;
    let cropper = null;
    let cropperReady = false;
    let cropObjectUrl = null;
    let croppedBlob = null;
    let croppedCanvas = null;
    let applyingImage = false;
    let overlaySequence = 0;
    const overlays = new Map();

    const setDocStatus = (message, state = 'info') => setStatus(docStatus, message, state);
    const setImageStatus = (message, state = 'info') => setStatus(imageStatus, message, state);

    const updateActions = () => {
        if (!actions) {
            return;
        }

        actions.classList.toggle('hidden', !pages.length);

        if (overlayCount) {
            overlayCount.textContent = `${overlays.size} gambar ditempel pada dokumen.`;
        }

        if (downloadPdfButton) {
            downloadPdfButton.disabled = !pdfBytes;
            downloadPdfButton.classList.toggle('hidden', !pdfBytes);
        }
    };

    const setConverting = (active, message = 'Menyiapkan layout halaman dan memeriksa heading...') => {
        convertLoader?.classList.toggle('hidden', !active);
        tool.setAttribute('aria-busy', active ? 'true' : 'false');

        if (convertMessage && active) {
            convertMessage.textContent = message;
        }
    };

    const populatePages = () => {
        if (!pageSelect) {
            return;
        }

        pageSelect.innerHTML = '';
        pages.forEach((page, index) => {
            const option = document.createElement('option');
            option.value = String(index);
            option.textContent = `Halaman ${index + 1}`;
            pageSelect.appendChild(option);
        });

        if (pageCount) {
            pageCount.textContent = `${pages.length} halaman`;
        }
    };

    const fitPages = () => {
        if (!preview) {
            return;
        }

        const availableWidth = Math.max(200, preview.clientWidth - 32);

        pages.forEach((page) => {
            const frame = page.parentElement;

            if (!frame?.classList.contains('sid-page-frame')) {
                return;
            }

            const pageWidth = page.offsetWidth || 1;
            const pageHeight = page.offsetHeight || 1;
            const scale = Math.min(1, availableWidth / pageWidth);

            page.style.transformOrigin = 'top left';
            page.style.transform = `scale(${scale})`;
            page.dataset.sidScale = String(scale);
            frame.style.width = `${pageWidth * scale}px`;
            frame.style.height = `${pageHeight * scale}px`;
            frame.style.margin = '0 auto 20px';
            frame.style.overflow = 'hidden';
        });
    };

    const clearPreview = () => {
        clearOverlays();
        overlaySequence = 0;
        preview.innerHTML = '';
        pages = [];
        if (pageSelect) {
            pageSelect.innerHTML = '';
        }
        if (pageCount) {
            pageCount.textContent = '';
        }
        previewWrap?.classList.add('hidden');
        actions?.classList.add('hidden');
    };

    const readErrorMessage = async (response) => {
        try {
            const data = await response.json();
            return data.message || 'Konversi DOCX gagal.';
        } catch (error) {
            return 'Konversi DOCX gagal. Coba lagi beberapa saat lagi.';
        }
    };

    const convertDocxToPdf = async (file, repairHeadings = []) => {
        const form = new FormData();
        form.append('document', file, file.name);
        repairHeadings.forEach((heading) => form.append('repair_headings[]', heading));

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const response = await fetch(previewUrl, {
            method: 'POST',
            body: form,
            headers: {
                Accept: 'application/pdf',
                ...(token ? { 'X-CSRF-TOKEN': token } : {}),
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            const error = new Error(await readErrorMessage(response));
            error.status = response.status;
            throw error;
        }

        const bytes = await response.arrayBuffer();

        if (bytes.byteLength < 5 || new TextDecoder().decode(bytes.slice(0, 5)) !== '%PDF-') {
            throw new Error('Server mengembalikan file preview yang tidak valid.');
        }

        return bytes;
    };

    const repairDocxFile = async (file, headings = []) => {
        const form = new FormData();
        form.append('document', file, file.name);
        headings.forEach((heading) => form.append('repair_headings[]', heading));

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const response = await fetch(repairUrl, {
            method: 'POST',
            body: form,
            headers: {
                Accept: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                ...(token ? { 'X-CSRF-TOKEN': token } : {}),
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error(await readErrorMessage(response));
        }

        return response.arrayBuffer();
    };

    const renderPdfPreview = async (bytes) => {
        const loadingTask = getDocument({ data: bytes.slice(0) });
        const pdf = await loadingTask.promise;
        const staging = document.createElement('div');
        const outputScale = Math.min(2, window.devicePixelRatio || 1);
        const stagedPages = [];

        staging.className = 'sid-pdf-pages';

        for (let pageNumber = 1; pageNumber <= pdf.numPages; pageNumber += 1) {
            const pdfPage = await pdf.getPage(pageNumber);
            const baseViewport = pdfPage.getViewport({ scale: PDF_CSS_SCALE });
            const renderViewport = pdfPage.getViewport({ scale: PDF_CSS_SCALE * outputScale });
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d', { alpha: true });

            canvas.width = Math.ceil(renderViewport.width);
            canvas.height = Math.ceil(renderViewport.height);
            canvas.style.width = `${baseViewport.width}px`;
            canvas.style.height = `${baseViewport.height}px`;
            canvas.className = 'sid-pdf-canvas';

            await pdfPage.render({
                canvasContext: context,
                viewport: renderViewport,
            }).promise;

            const page = document.createElement('div');
            page.className = 'sid-page';
            page.dataset.sidPage = String(pageNumber - 1);
            page.style.width = `${baseViewport.width}px`;
            page.style.height = `${baseViewport.height}px`;
            page.appendChild(canvas);

            const frame = document.createElement('div');
            frame.className = 'sid-page-frame';
            frame.appendChild(page);
            staging.appendChild(frame);
            stagedPages.push(page);
            pdfPage.cleanup();
        }

        return { pdf, staging, stagedPages };
    };

    const paginateFallbackSections = (staging, sections) => {
        const expanded = [];

        sections.forEach((section) => {
            const article = section.querySelector(':scope > article');

            if (!article) {
                expanded.push(section);
                return;
            }

            const children = Array.from(article.children);

            if (!children.length) {
                expanded.push(section);
                return;
            }

            const style = getComputedStyle(section);
            const minHeightRaw = parseFloat(section.style.minHeight || '0');
            const minHeight = section.style.minHeight?.includes('pt')
                ? minHeightRaw * (96 / 72)
                : minHeightRaw;
            const nominalHeight = Math.max(600, minHeight || section.offsetHeight || 1344);
            const capacity = Math.max(
                320,
                nominalHeight
                    - (parseFloat(style.paddingTop) || 0)
                    - (parseFloat(style.paddingBottom) || 0)
                    - 80
            );

            const buckets = [];
            let current = [];
            let usedHeight = 0;

            children.forEach((child) => {
                const childStyle = getComputedStyle(child);
                const childHeight = (child.offsetHeight || 0)
                    + (parseFloat(childStyle.marginTop) || 0)
                    + (parseFloat(childStyle.marginBottom) || 0);

                if (current.length && usedHeight + childHeight > capacity) {
                    buckets.push(current);
                    current = [];
                    usedHeight = 0;
                }

                current.push(child);
                usedHeight += childHeight;
            });

            if (current.length) {
                buckets.push(current);
            }

            if (buckets.length <= 1) {
                expanded.push(section);
                return;
            }

            while (article.firstChild) {
                article.removeChild(article.firstChild);
            }

            buckets[0].forEach((node) => article.appendChild(node));
            expanded.push(section);

            let insertAfter = section.parentElement;

            buckets.slice(1).forEach((bucket) => {
                const clone = section.cloneNode(false);
                const clonedArticle = article.cloneNode(false);
                clone.removeAttribute('data-sid-page');
                bucket.forEach((node) => clonedArticle.appendChild(node));
                clone.appendChild(clonedArticle);

                const frame = document.createElement('div');
                frame.className = 'sid-page-frame';
                frame.appendChild(clone);
                insertAfter.parentNode.insertBefore(frame, insertAfter.nextSibling);
                insertAfter = frame;
                expanded.push(clone);
            });
        });

        if (!staging.querySelector('.sid-page-frame')) {
            return expanded;
        }

        return expanded;
    };

    const renderBrowserPreview = async (buffer) => {
        const { renderAsync } = await import('docx-preview');
        const staging = document.createElement('div');
        staging.className = 'sid-pdf-pages sid-browser-pages';

        await renderAsync(buffer.slice(0), staging, null, {
            className: 'docx',
            inWrapper: true,
            breakPages: true,
            ignoreLastRenderedPageBreak: false,
            ignoreWidth: false,
            ignoreHeight: false,
            useBase64URL: false,
        });

        await Promise.all(
            Array.from(staging.querySelectorAll('img')).map((img) => {
                if (img.complete && img.naturalWidth > 0) {
                    return Promise.resolve();
                }

                return new Promise((resolve) => {
                    img.addEventListener('load', resolve, { once: true });
                    img.addEventListener('error', resolve, { once: true });
                });
            })
        );

        if (document.fonts?.ready) {
            await document.fonts.ready;
        }

        await new Promise((resolve) => window.setTimeout(resolve, 80));

        const sections = Array.from(staging.querySelectorAll('section.docx'));

        sections.forEach((section) => {
            section.classList.add('sid-page');
            section.style.flexShrink = '0';
            section.style.margin = '0';
            section.style.background = '#ffffff';

            const frame = document.createElement('div');
            frame.className = 'sid-page-frame';
            section.parentNode.insertBefore(frame, section);
            frame.appendChild(section);
        });

        const measurementHost = document.createElement('div');
        measurementHost.style.cssText = 'position:fixed;left:-10000px;top:0;width:1000px;visibility:hidden;pointer-events:none;';
        document.body.appendChild(measurementHost);
        measurementHost.appendChild(staging);
        await new Promise((resolve) => window.requestAnimationFrame(resolve));

        const stagedPages = paginateFallbackSections(staging, sections);

        measurementHost.removeChild(staging);
        measurementHost.remove();

        stagedPages.forEach((page, index) => {
            page.dataset.sidPage = String(index);
        });

        return { staging, stagedPages };
    };

    const normalizePdfText = (value) => value.toLowerCase().replace(/\s+/g, ' ').trim();

    const extractPageLines = async (pdf) => {
        const pageLines = [];

        for (let pageNumber = 1; pageNumber <= pdf.numPages; pageNumber += 1) {
            const page = await pdf.getPage(pageNumber);
            const content = await page.getTextContent({ normalizeWhitespace: true });
            const groups = new Map();

            content.items.forEach((item) => {
                if (typeof item.str !== 'string' || item.str.trim() === '') {
                    return;
                }

                const y = Math.round(item.transform?.[5] || 0);
                const key = Array.from(groups.keys()).find((value) => Math.abs(value - y) <= 3) ?? y;

                if (! groups.has(key)) {
                    groups.set(key, []);
                }

                groups.get(key).push({
                    x: item.transform?.[4] || 0,
                    text: item.str,
                });
            });

            const lines = Array.from(groups.entries())
                .sort((a, b) => b[0] - a[0])
                .map(([, items]) => items.sort((a, b) => a.x - b.x).map((item) => item.text).join(' ').replace(/\s+/g, ' ').trim())
                .filter((line) => line !== '' && !/^[\dIVXLC .-]+$/i.test(line));

            pageLines.push(lines);
            page.cleanup();
        }

        return pageLines;
    };

    const detectOrphanHeadings = async (pdf) => {
        if (!pdf || pdf.numPages < 2) {
            return [];
        }

        const pageLines = await extractPageLines(pdf);
        const headings = [];

        pageLines.slice(0, -1).forEach((lines, pageIndex) => {
            const nextLines = pageLines[pageIndex + 1] || [];
            const lastLine = lines[lines.length - 1] || '';
            const nextLine = nextLines[0] || '';
            const headingLike = /^\d+(?:\.\d+)*\.?\s+\S/u.test(lastLine)
                && lastLine.length <= 120
                && !/^\d+(?:\.\d+)*$/u.test(lastLine)
                && nextLine !== '';

            if (headingLike) {
                headings.push(lastLine);
            }
        });

        return Array.from(new Set(headings)).slice(0, 20);
    };

    const extractDocxParagraphs = async (buffer) => {
        const zip = await JSZip.loadAsync(buffer);
        const documentFile = zip.file('word/document.xml');

        if (!documentFile) {
            return [];
        }

        const documentXml = await documentFile.async('string');
        const xmlDoc = new DOMParser().parseFromString(documentXml, 'application/xml');

        if (xmlDoc.querySelector('parsererror')) {
            return [];
        }

        const body = Array.from(xmlDoc.getElementsByTagName('*')).find((node) => node.localName === 'body');

        if (!body) {
            return [];
        }

        return Array.from(body.children)
            .filter((node) => node.localName !== 'sectPr')
            .map((node) => ({
                type: node.localName,
                text: normalizePdfText(Array.from(node.getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 't')).map((text) => text.textContent).join(' ')),
            }));
    };

    const buildPageParagraphMap = async (pdf, buffer) => {
        const pageLines = await extractPageLines(pdf);
        const paragraphs = await extractDocxParagraphs(buffer);
        const starts = [0];
        let cursor = 0;

        for (let pageIndex = 1; pageIndex < pdf.numPages; pageIndex += 1) {
            const lines = pageLines[pageIndex] || [];
            let match = null;

            for (const line of lines.slice(0, 12)) {
                const normalized = normalizePdfText(line);

                if (normalized.length < 8) {
                    continue;
                }

                for (let paragraphIndex = cursor; paragraphIndex < paragraphs.length; paragraphIndex += 1) {
                    const paragraph = paragraphs[paragraphIndex];

                    if (paragraph.type !== 'p' || paragraph.text.length < 8) {
                        continue;
                    }

                    if (paragraph.text.startsWith(normalized)
                        || normalized.startsWith(paragraph.text.slice(0, Math.min(80, paragraph.text.length)))
                        || paragraph.text.includes(normalized)) {
                        match = paragraphIndex;
                        break;
                    }
                }

                if (match !== null) {
                    break;
                }
            }

            if (match === null) {
                match = Math.min(
                    Math.max(cursor, Math.floor((pageIndex / Math.max(1, pdf.numPages)) * paragraphs.length)),
                    Math.max(0, paragraphs.length - 1)
                );
            }

            starts[pageIndex] = match;
            cursor = match + 1;
        }

        return starts;
    };

    const loadDocx = async (file) => {
        if (!file) {
            return;
        }

        if (!/\.docx$/i.test(file.name)) {
            setDocStatus('File harus berformat DOCX.', 'error');
            return;
        }

        if (file.size > 25 * 1024 * 1024) {
            setDocStatus('Ukuran DOCX maksimal 25 MB.', 'error');
            return;
        }

        const requestId = ++loadSequence;
        setConverting(true);
        setDocStatus(previewMode === 'browser' ? 'Menyiapkan preview browser...' : 'Mengirim DOCX ke converter...', 'info');

        try {
            let nextBuffer = await file.arrayBuffer();
            let convertedPdf = null;
            let fallback = previewMode === 'browser';
            let fallbackRepaired = false;

            if (fallback) {
                setConverting(true, 'Mode browser: menyiapkan halaman dan heading...');
                setDocStatus('Mode preview browser aktif; DOCX tidak dikirim ke LibreOffice.', 'warning');
            } else {
                try {
                    convertedPdf = await convertDocxToPdf(file);
                } catch (error) {
                    if (requestId !== loadSequence) {
                        return;
                    }

                    if (error.status && error.status < 500) {
                        throw error;
                    }

                    fallback = true;
                    setConverting(true, 'Converter tidak tersedia. Menyiapkan preview browser...');
                    setDocStatus('Converter tidak tersedia; memakai preview browser (perkiraan, bukan Word exact).', 'warning');
                }
            }

            let result;
            let repaired = false;
            let orphanHeadings = [];

            if (fallback) {
                try {
                    nextBuffer = await repairDocxFile(file);
                    fallbackRepaired = true;
                } catch (error) {
                    console.warn('Gagal merapikan DOCX fallback, memakai file asli.', error);
                }

                result = await renderBrowserPreview(nextBuffer);
            } else {
                if (requestId !== loadSequence) {
                    return;
                }

                setDocStatus('Merender preview PDF...', 'info');
                result = await renderPdfPreview(convertedPdf);

                if (requestId !== loadSequence) {
                    await result.pdf.destroy();
                    return;
                }

                orphanHeadings = await detectOrphanHeadings(result.pdf);

                if (requestId !== loadSequence) {
                    await result.pdf.destroy();
                    return;
                }

                if (orphanHeadings.length) {
                    setConverting(true, 'Merapikan heading yang tertinggal, lalu konversi ulang...');
                    setDocStatus('Merapikan heading yang tertinggal di halaman sebelumnya...', 'info');
                    await result.pdf.destroy();
                    convertedPdf = await convertDocxToPdf(file, orphanHeadings);

                    if (requestId !== loadSequence) {
                        return;
                    }

                    result = await renderPdfPreview(convertedPdf);
                    repaired = true;
                }
            }

            if (requestId !== loadSequence) {
                await result.pdf?.destroy();
                return;
            }

            const previousPdf = pdfDocument;

            clearPreview();
            preview.appendChild(result.staging);
            previewWrap?.classList.remove('hidden');
            pdfDocument = result.pdf || null;
            fallbackMode = fallback;
            docxFile = file;
            docxBuffer = nextBuffer;
            docxRepaired = fallbackRepaired;
            docxRepairHeadings = repaired ? orphanHeadings : [];
            pdfBytes = fallback ? null : convertedPdf;
            pages = result.stagedPages;
            populatePages();
            fitPages();
            updateActions();

            if (previewLabel) {
                previewLabel.textContent = fallback ? 'Preview Browser (perkiraan)' : 'Preview PDF LibreOffice';
            }

            if (fallback) {
                setDocStatus(`Dokumen siap: ${pages.length} halaman (preview browser, akurasi perkiraan).`, 'warning');
            } else {
                setDocStatus(`Dokumen siap: ${pages.length} halaman (preview PDF LibreOffice${repaired ? ', heading dirapikan otomatis' : ''}).`, 'success');
            }

            if (previousPdf) {
                previousPdf.destroy().catch(() => {});
            }
        } catch (error) {
            console.error(error);

            if (requestId !== loadSequence) {
                return;
            }

            setDocStatus(error.message || 'Gagal membuat preview DOCX.', 'error');
        } finally {
            if (requestId === loadSequence) {
                setConverting(false);
            }
        }
    };

    const loadPdf = async (file) => {
        if (!file) {
            return;
        }

        if (!/\.pdf$/i.test(file.name)) {
            setDocStatus('File harus berformat PDF.', 'error');
            return;
        }

        if (file.size > 25 * 1024 * 1024) {
            setDocStatus('Ukuran PDF maksimal 25 MB.', 'error');
            return;
        }

        const requestId = ++loadSequence;
        setConverting(true, 'Membaca PDF...');
        setDocStatus('Membaca PDF...', 'info');

        try {
            const bytes = await file.arrayBuffer();
            const result = await renderPdfPreview(bytes);

            if (requestId !== loadSequence) {
                await result.pdf.destroy();
                return;
            }

            const previousPdf = pdfDocument;

            clearPreview();
            preview.appendChild(result.staging);
            previewWrap?.classList.remove('hidden');
            pdfDocument = result.pdf;
            fallbackMode = false;
            docxFile = file;
            docxBuffer = null;
            pdfBytes = bytes;
            docxRepaired = false;
            docxRepairHeadings = [];
            pages = result.stagedPages;
            populatePages();
            fitPages();
            updateActions();

            if (previewLabel) {
                previewLabel.textContent = 'Preview PDF';
            }

            setDocStatus(`PDF siap: ${pages.length} halaman.`, 'success');

            if (previousPdf) {
                previousPdf.destroy().catch(() => {});
            }
        } catch (error) {
            console.error(error);

            if (requestId === loadSequence) {
                setDocStatus('Gagal membaca PDF. Pastikan file valid dan tidak terenkripsi.', 'error');
            }
        } finally {
            if (requestId === loadSequence) {
                setConverting(false);
            }
        }
    };

    const downloadPdf = async () => {
        if (!pdfBytes) {
            setDocStatus('PDF belum tersedia. Konversi dokumen terlebih dahulu.', 'error');
            return;
        }

        const base = sanitizeFilename((docxFile?.name || 'dokumen').replace(/\.(docx|pdf)$/i, ''), 'dokumen');

        if (!overlays.size) {
            downloadBlob(new Blob([pdfBytes], { type: 'application/pdf' }), `${base}-set-image.pdf`);
            return;
        }

        setConverting(true, 'Menyiapkan PDF dengan gambar overlay...');
        setDocStatus('Menyiapkan PDF final...', 'info');

        try {
            const pdf = await PDFDocument.load(pdfBytes);
            const pdfPages = pdf.getPages();

            for (const item of overlays.values()) {
                const pageElement = pages[item.pageIndex];
                const pdfPage = pdfPages[item.pageIndex];

                if (!pageElement || !pdfPage) {
                    continue;
                }

                const image = await pdf.embedPng(await item.blob.arrayBuffer());
                const pageWidth = pdfPage.getWidth();
                const pageHeight = pdfPage.getHeight();
                const scaleX = pageWidth / Math.max(1, pageElement.offsetWidth);
                const scaleY = pageHeight / Math.max(1, pageElement.offsetHeight);
                const left = parseFloat(item.el.style.left || '0');
                const top = parseFloat(item.el.style.top || '0');
                const width = parseFloat(item.el.style.width || '0');
                const height = parseFloat(item.el.style.height || '0');

                pdfPage.drawImage(image, {
                    x: left * scaleX,
                    y: pageHeight - (top + height) * scaleY,
                    width: width * scaleX,
                    height: height * scaleY,
                });
            }

            const output = await pdf.save();
            downloadBlob(new Blob([output], { type: 'application/pdf' }), `${base}-set-image.pdf`);
            setDocStatus('PDF final berhasil dibuat.', 'success');
        } catch (error) {
            console.error(error);
            setDocStatus('Gagal membuat PDF final.', 'error');
        } finally {
            setConverting(false);
        }
    };

    const filterCss = () => FILTER_PREVIEW_CSS[filterSelect?.value] || 'none';

    const applyTransparencyToCanvas = (sourceCanvas) => {
        if (!transparentBg?.checked) {
            return sourceCanvas;
        }

        const output = document.createElement('canvas');
        output.width = sourceCanvas.width;
        output.height = sourceCanvas.height;

        const ctx = output.getContext('2d');

        if (!ctx) {
            return sourceCanvas;
        }

        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(sourceCanvas, 0, 0);

        const imageData = ctx.getImageData(0, 0, output.width, output.height);
        const data = imageData.data;

        for (let i = 0; i < data.length; i += 4) {
            const luminance = 0.2126 * data[i] + 0.7152 * data[i + 1] + 0.0722 * data[i + 2];

            if (luminance > 238) {
                data[i + 3] = 0;
            } else if (luminance > 210) {
                data[i + 3] = Math.round(data[i + 3] * (1 - (luminance - 210) / 28));
            }
        }

        ctx.putImageData(imageData, 0, 0);

        return output;
    };

    const updateFilterPreview = () => {
        const css = filterCss();

        if (cropper?.image) {
            cropper.image.style.filter = css;
        }

        document.querySelectorAll('#sid-editor .cropper-view-box img, #sid-editor .cropper-canvas img').forEach((img) => {
            img.style.filter = css;
        });
    };

    const initCropper = (file) => {
        if (!cropImage) {
            return;
        }

        if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
            setImageStatus('File harus berupa gambar PNG, JPG, atau WebP.', 'error');
            return;
        }

        if (file.size > 15 * 1024 * 1024) {
            setImageStatus('Ukuran gambar maksimal 15 MB.', 'error');
            return;
        }

        if (cropObjectUrl) {
            URL.revokeObjectURL(cropObjectUrl);
            cropObjectUrl = null;
        }

        if (cropper) {
            cropper.destroy();
            cropper = null;
        }

        cropperReady = false;
        const objectUrl = URL.createObjectURL(file);
        cropObjectUrl = objectUrl;

        cropImage.onload = () => {
            editor?.classList.remove('hidden');

            try {
                cropper = new Cropper(cropImage, {
                    viewMode: 1,
                    dragMode: 'move',
                    checkOrientation: false,
                    checkCrossOrigin: false,
                    autoCropArea: 0.9,
                    responsive: true,
                    background: false,
                    guides: true,
                    highlight: false,
                    ready() {
                        cropperReady = true;
                        setImageStatus(`Gambar siap: ${file.name} (${formatBytes(file.size)}).`, 'success');
                        updateFilterPreview();
                    },
                });
            } catch (error) {
                console.error(error);
                setImageStatus(`Gagal menyiapkan crop: ${error.message}`, 'error');
            }

            croppedBlob = null;
            croppedCanvas = null;
        };

        cropImage.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            cropObjectUrl = null;
            editor?.classList.add('hidden');
            setImageStatus('Gagal memuat gambar. Pastikan file gambar valid dan tidak rusak.', 'error');
        };

        cropImage.src = objectUrl;
    };

    const applyImage = async () => {
        if (applyingImage) {
            return;
        }

        if (!cropper) {
            setImageStatus('Upload gambar terlebih dahulu.', 'error');
            return;
        }

        if (!pages.length || !pageSelect) {
            setImageStatus('Upload dokumen PDF terlebih dahulu.', 'error');
            return;
        }

        const pageIndex = Number(pageSelect.value || 0);
        const page = pages[pageIndex];

        if (!page) {
            setImageStatus('Halaman tujuan tidak ditemukan.', 'error');
            return;
        }

        cropperReady = cropperReady || Boolean(cropper.ready);

        if (!cropper.ready) {
            setImageStatus('Area crop masih disiapkan. Tunggu sebentar lalu klik lagi.', 'error');
            return;
        }

        const sourceCanvas = cropper.getCroppedCanvas({
            maxWidth: 1800,
            maxHeight: 1800,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high',
        });

        if (!sourceCanvas) {
            setImageStatus('Area crop belum siap. Coba crop ulang gambar.', 'error');
            return;
        }

        applyingImage = true;
        applyButton.disabled = true;
        setImageStatus('Memproses filter gambar...', 'info');

        try {
            const filterId = filterSelect?.value || 'original';
            const filteredCanvas = await applyScanFilter(sourceCanvas, filterId);
            croppedCanvas = applyTransparencyToCanvas(filteredCanvas);

            const blob = await new Promise((resolve) => {
                croppedCanvas.toBlob(resolve, 'image/png');
            });

            if (!blob) {
                setImageStatus('Gagal membuat gambar hasil crop.', 'error');
                return;
            }

            croppedBlob = blob;

            const pageWidth = page.clientWidth;
            const pageHeight = page.clientHeight;
            const ratio = croppedCanvas.width / croppedCanvas.height;
            let width = Math.min(pageWidth * 0.32, 320);
            let height = width / ratio;

            if (height > pageHeight * 0.35) {
                height = pageHeight * 0.35;
                width = height * ratio;
            }

            const offset = (overlaySequence % 5) * 12;
            const left = Math.max(8, (pageWidth - width) / 2 + offset);
            const top = Math.max(8, (pageHeight - height) / 2 + offset);

            createOverlay(page, pageIndex, blob, left, top, width, height);
            setImageStatus(
                layerSelect?.value === 'behind'
                    ? 'Gambar ditempel. Preview PDF menampilkan layer belakang secara transparan; hasil export tetap di belakang teks.'
                    : 'Gambar ditempel. Geser atau ubah ukurannya sesuai kebutuhan.',
                'success'
            );

            if (sourceCanvas !== croppedCanvas) {
                sourceCanvas.width = 0;
                sourceCanvas.height = 0;
            }

            if (filteredCanvas !== croppedCanvas && filteredCanvas !== sourceCanvas) {
                filteredCanvas.width = 0;
                filteredCanvas.height = 0;
            }
        } catch (error) {
            console.error(error);
            setImageStatus(error.message || 'Gagal memproses filter gambar.', 'error');
        } finally {
            applyingImage = false;
            applyButton.disabled = false;
        }
    };

    const bindOverlayInteractions = (overlay) => {
        let mode = null;
        let startX = 0;
        let startY = 0;
        let startLeft = 0;
        let startTop = 0;
        let startWidth = 0;
        let startHeight = 0;
        let ratio = 1;

        overlay.addEventListener('pointerdown', (event) => {
            if (event.target.closest('.sid-overlay-toolbar') || event.target.closest('.sid-resize')) {
                return;
            }

            mode = 'move';
            startX = event.clientX;
            startY = event.clientY;
            startLeft = parseFloat(overlay.style.left || '0');
            startTop = parseFloat(overlay.style.top || '0');
            overlay.setPointerCapture(event.pointerId);
            event.preventDefault();
        });

        overlay.querySelector('.sid-resize')?.addEventListener('pointerdown', (event) => {
            mode = 'resize';
            startX = event.clientX;
            startY = event.clientY;
            startWidth = overlay.offsetWidth;
            startHeight = overlay.offsetHeight;
            ratio = startWidth / startHeight;
            event.currentTarget.setPointerCapture(event.pointerId);
            event.preventDefault();
            event.stopPropagation();
        });

        overlay.addEventListener('pointermove', (event) => {
            if (!mode) {
                return;
            }

            const page = overlay.closest('.sid-page');
            const pageWidth = page?.offsetWidth || page?.clientWidth || 0;
            const pageHeight = page?.offsetHeight || page?.clientHeight || 0;
            const scale = Number(page?.dataset.sidScale || 1) || 1;

            if (mode === 'move') {
                const left = Math.min(Math.max(0, startLeft + (event.clientX - startX) / scale), Math.max(0, pageWidth - overlay.offsetWidth));
                const top = Math.min(Math.max(0, startTop + (event.clientY - startY) / scale), Math.max(0, pageHeight - overlay.offsetHeight));
                overlay.style.left = `${left}px`;
                overlay.style.top = `${top}px`;
            }

            if (mode === 'resize') {
                const left = parseFloat(overlay.style.left || '0');
                const top = parseFloat(overlay.style.top || '0');
                const deltaX = (event.clientX - startX) / scale;
                const deltaY = (event.clientY - startY) / scale;
                const delta = (deltaX + deltaY * ratio) / 2;
                const maxWidth = Math.min(pageWidth - left, (pageHeight - top) * ratio);
                const width = Math.max(30, Math.min(maxWidth, startWidth + delta));
                const height = width / ratio;
                overlay.style.width = `${width}px`;
                overlay.style.height = `${height}px`;
            }
        });

        const stop = () => {
            mode = null;
        };

        overlay.addEventListener('pointerup', stop);
        overlay.addEventListener('pointercancel', stop);
    };

    const createOverlay = (page, pageIndex, blob, left, top, width, height) => {
        overlaySequence += 1;
        const id = `overlay-${overlaySequence}`;
        const overlay = document.createElement('div');

        overlay.className = `sid-overlay${layerSelect?.value === 'behind' ? ' sid-overlay--behind' : ''}`;
        overlay.dataset.overlayId = id;
        overlay.style.left = `${left}px`;
        overlay.style.top = `${top}px`;
        overlay.style.width = `${width}px`;
        overlay.style.height = `${height}px`;

        const img = document.createElement('img');
        img.src = URL.createObjectURL(blob);
        img.alt = 'Gambar overlay';

        const toolbar = document.createElement('div');
        toolbar.className = 'sid-overlay-toolbar';

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.title = 'Hapus gambar';
        remove.setAttribute('aria-label', 'Hapus gambar');
        remove.textContent = '×';
        remove.addEventListener('click', (event) => {
            event.stopPropagation();
            URL.revokeObjectURL(img.src);
            overlay.remove();
            overlays.delete(id);
            updateActions();
        });

        toolbar.appendChild(remove);

        const resize = document.createElement('div');
        resize.className = 'sid-resize';
        resize.title = 'Ubah ukuran';

        overlay.appendChild(img);
        overlay.appendChild(toolbar);
        overlay.appendChild(resize);
        page.appendChild(overlay);

        overlays.set(id, {
            id,
            pageIndex,
            el: overlay,
            blob,
        });

        bindOverlayInteractions(overlay);
        updateActions();
    };

    const clearOverlays = () => {
        overlays.forEach((item) => {
            const image = item.el.querySelector('img');
            if (image?.src) {
                URL.revokeObjectURL(image.src);
            }
            image?.removeAttribute('src');
            item.el.remove();
        });
        overlays.clear();
        updateActions();
    };

    const buildAnchorXml = ({ relId, docPrId, relHeight, emuX, emuY, emuW, emuH, behind, index }) => {
        return `<w:r><w:drawing><wp:anchor distT="0" distB="0" distL="0" distR="0" simplePos="0" relativeHeight="${relHeight}" behindDoc="${behind ? 1 : 0}" locked="0" layoutInCell="0" allowOverlap="1" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><wp:simplePos x="0" y="0"/><wp:positionH relativeFrom="page"><wp:posOffset>${emuX}</wp:posOffset></wp:positionH><wp:positionV relativeFrom="page"><wp:posOffset>${emuY}</wp:posOffset></wp:positionV><wp:extent cx="${emuW}" cy="${emuH}"/><wp:effectExtent l="0" t="0" r="0" b="0"/><wp:wrapNone/><wp:docPr id="${docPrId}" name="Set Image ${index + 1}"/><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic><pic:nvPicPr><pic:cNvPr id="${docPrId}" name="set-image-${index + 1}.png"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed="${relId}"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="${emuW}" cy="${emuH}"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:anchor></w:drawing></w:r>`;
    };

    const exportDocx = async () => {
        if (!docxBuffer) {
            setDocStatus('Upload DOCX terlebih dahulu.', 'error');
            return;
        }

        try {
            exportDocxButton.disabled = true;
            setDocStatus('Merapikan DOCX...', 'info');

            if (!docxRepaired && docxFile) {
                try {
                    docxBuffer = await repairDocxFile(docxFile, docxRepairHeadings);
                    docxRepaired = true;
                } catch (error) {
                    console.warn('Gagal merapikan DOCX, memakai file asli.', error);
                }
            }

            setDocStatus('Membuat DOCX...', 'info');

            const zip = await JSZip.loadAsync(docxBuffer);
            const documentFile = zip.file('word/document.xml');
            const relsFile = zip.file('word/_rels/document.xml.rels');
            const typesFile = zip.file('[Content_Types].xml');

            if (!documentFile || !relsFile || !typesFile) {
                throw new Error('Struktur DOCX tidak lengkap.');
            }

            let documentXml = await documentFile.async('string');
            let relsXml = await relsFile.async('string');
            let typesXml = await typesFile.async('string');
            const anchorRuns = [];
            const parser = new DOMParser();
            const xmlDoc = parser.parseFromString(documentXml, 'application/xml');

            if (xmlDoc.querySelector('parsererror')) {
                throw new Error('document.xml tidak valid.');
            }

            const body = Array.from(xmlDoc.getElementsByTagName('*')).find((node) => node.localName === 'body');

            if (!body) {
                throw new Error('Body DOCX tidak ditemukan.');
            }

            const bodyChildren = Array.from(body.children).filter((node) => node.localName !== 'sectPr');
            const pageStarts = pdfDocument
                ? await buildPageParagraphMap(pdfDocument, docxBuffer)
                : pages.map((page, pageIndex) => Math.floor((pageIndex / Math.max(1, pages.length)) * bodyChildren.length));
            const usedDocPrIds = new Set();
            const usedRelHeights = new Set();
            const usedRelIds = new Set();

            Array.from(xmlDoc.getElementsByTagName('*')).forEach((node) => {
                if (node.localName === 'docPr' || node.localName === 'cNvPr') {
                    const id = Number(node.getAttribute('id'));

                    if (Number.isFinite(id)) {
                        usedDocPrIds.add(id);
                    }
                }

                if (node.localName === 'anchor') {
                    const height = Number(node.getAttribute('relativeHeight'));

                    if (Number.isFinite(height)) {
                        usedRelHeights.add(height);
                    }
                }
            });

            const relIdMatches = relsXml.matchAll(/Id="([^"]+)"/g);

            for (const match of relIdMatches) {
                usedRelIds.add(match[1]);
            }

            let nextDocPrId = Math.max(0, ...usedDocPrIds) + 1;
            let nextRelHeight = Math.max(0, ...usedRelHeights) + 1;
            let relCounter = 0;
            const nextRelId = () => {
                let relId;

                do {
                    relCounter += 1;
                    relId = `rIdSid${relCounter}`;
                } while (usedRelIds.has(relId));

                usedRelIds.add(relId);

                return relId;
            };

            let index = 0;

            for (const item of overlays.values()) {
                const page = pages[item.pageIndex];
                const overlay = item.el;

                if (!page) {
                    continue;
                }

                const pageWidth = page.offsetWidth || 1;
                const pageHeight = page.offsetHeight || 1;
                const x = parseFloat(overlay.style.left || '0');
                const y = parseFloat(overlay.style.top || '0');
                const width = overlay.offsetWidth;
                const height = overlay.offsetHeight;
                const behind = overlay.classList.contains('sid-overlay--behind');
                const filename = `sid-overlay-${Date.now()}-${index}.png`;
                const mediaPath = `word/media/${filename}`;
                const relId = nextRelId();
                const docPrId = nextDocPrId++;
                const relHeight = nextRelHeight++;
                const emuX = Math.round(x * EMU_PER_PX);
                const emuY = Math.round(y * EMU_PER_PX);
                const emuW = Math.round(width * EMU_PER_PX);
                const emuH = Math.round(height * EMU_PER_PX);

                zip.file(mediaPath, await item.blob.arrayBuffer());
                relsXml = relsXml.replace(
                    '</Relationships>',
                    `<Relationship Id="${relId}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/${filename}"/></Relationships>`
                );

                anchorRuns.push({
                    pageIndex: item.pageIndex,
                    xml: buildAnchorXml({
                        relId,
                        docPrId,
                        relHeight,
                        emuX,
                        emuY,
                        emuW,
                        emuH,
                        behind,
                        index,
                    }),
                });

                index += 1;
            }

            if (!/Extension="png"/i.test(typesXml)) {
                typesXml = typesXml.replace(
                    '</Types>',
                    '<Default Extension="png" ContentType="image/png"/></Types>'
                );
            }

            if (anchorRuns.length) {
                const anchorDoc = parser.parseFromString(
                    `<root xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">${anchorRuns.map((item) => item.xml).join('')}</root>`,
                    'application/xml'
                );

                if (anchorDoc.querySelector('parsererror')) {
                    throw new Error('Anchor DOCX tidak valid.');
                }

                const anchorNodes = Array.from(anchorDoc.documentElement.children);
                const fallbackParagraph = bodyChildren.find((node) => node.localName === 'p');

                anchorRuns.forEach((item, anchorIndex) => {
                    const startIndex = Math.min(
                        Math.max(0, pageStarts[item.pageIndex] ?? 0),
                        Math.max(0, bodyChildren.length - 1)
                    );
                    let paragraph = null;

                    for (let index = startIndex; index < bodyChildren.length; index += 1) {
                        if (bodyChildren[index].localName === 'p') {
                            paragraph = bodyChildren[index];
                            break;
                        }
                    }

                    if (!paragraph) {
                        for (let index = startIndex - 1; index >= 0; index -= 1) {
                            if (bodyChildren[index].localName === 'p') {
                                paragraph = bodyChildren[index];
                                break;
                            }
                        }
                    }

                    paragraph = paragraph || fallbackParagraph;

                    if (!paragraph || !anchorNodes[anchorIndex]) {
                        return;
                    }

                    const pPr = Array.from(paragraph.children).find((node) => node.localName === 'pPr');
                    paragraph.insertBefore(
                        xmlDoc.importNode(anchorNodes[anchorIndex], true),
                        pPr ? pPr.nextSibling : paragraph.firstChild
                    );
                });

                documentXml = new XMLSerializer().serializeToString(xmlDoc);
            }

            zip.file('word/document.xml', documentXml);
            zip.file('word/_rels/document.xml.rels', relsXml);
            zip.file('[Content_Types].xml', typesXml);

            const output = await zip.generateAsync({
                type: 'blob',
                mimeType: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            });

            const base = sanitizeFilename((docxFile?.name || 'dokumen').replace(/\.(docx|pdf)$/i, ''), 'dokumen');
            downloadBlob(output, `${base}-set-image.docx`);
            setDocStatus(`DOCX berhasil dibuat (${formatBytes(output.size)}).`, 'success');
        } catch (error) {
            console.error(error);
            setDocStatus('Gagal membuat DOCX. Pastikan struktur dokumen valid.', 'error');
        } finally {
            exportDocxButton.disabled = false;
        }
    };

    const preparePrintStyles = () => {
        const existing = document.querySelector('#sid-print-page-style');
        existing?.remove();

        if (!pages.length) {
            return;
        }

        const sizes = new Map();
        const style = document.createElement('style');

        style.id = 'sid-print-page-style';

        if (fallbackMode) {
            const width = Math.round(pages[0].offsetWidth || 0);
            const height = Math.round(pages[0].offsetHeight || 0);

            if (width && height) {
                style.textContent = `@media print { @page { size: ${width}px ${height}px; margin: 0; } }`;
                document.head.appendChild(style);
            }

            return;
        }

        pages.forEach((page) => {
            const width = Math.round(page.offsetWidth || 0);
            const height = Math.round(page.offsetHeight || 0);

            if (!width || !height) {
                return;
            }

            const name = `sidpage${width}x${height}`;
            sizes.set(name, { width, height });
            page.style.setProperty('page', name);
        });

        style.textContent = `@media print {${Array.from(sizes.entries()).map(([name, size]) => `@page ${name} { size: ${size.width}px ${size.height}px; margin: 0; }`).join('')}}`;
        document.head.appendChild(style);
    };

    bindDropzone(docDropzone, docInput, (files) => loadPdf(files[0]));
    bindDropzone(imageDropzone, imageInput, (files) => initCropper(files[0]));

    filterSelect?.addEventListener('change', updateFilterPreview);
    transparentBg?.addEventListener('change', updateFilterPreview);
    applyButton?.addEventListener('click', applyImage);
    exportDocxButton?.addEventListener('click', exportDocx);
    downloadPdfButton?.addEventListener('click', downloadPdf);
    printButton?.addEventListener('click', () => {
        preparePrintStyles();
        window.print();
    });
    window.addEventListener('beforeprint', preparePrintStyles);
    clearOverlaysButton?.addEventListener('click', clearOverlays);
    window.addEventListener('resize', fitPages);

    if (preview && 'ResizeObserver' in window) {
        let fitFrame = 0;
        const observer = new ResizeObserver(() => {
            window.cancelAnimationFrame(fitFrame);
            fitFrame = window.requestAnimationFrame(fitPages);
        });
        observer.observe(preview);
    }

    updateActions();
}
