import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.css';
import { PDFDocument, rgb } from 'pdf-lib';
import { bindDropzone, downloadBlob, formatBytes, sanitizeFilename, setStatus } from './shared.js';

const MAX_FILE_BYTES = 15 * 1024 * 1024;
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_WORK_DIMENSION = 3000;
const MIN_QUALITY_DIMENSION = 600;
const MM_TO_PT = 72 / 25.4;
const GAP_MM = 3;

const SIZES = {
    '2x3': { id: '2x3', label: '2 × 3 cm', widthCm: 2, heightCm: 3, widthPx: 236, heightPx: 354 },
    '3x4': { id: '3x4', label: '3 × 4 cm', widthCm: 3, heightCm: 4, widthPx: 354, heightPx: 472 },
    '4x6': { id: '4x6', label: '4 × 6 cm', widthCm: 4, heightCm: 6, widthPx: 472, heightPx: 709 },
};

const PAPERS = {
    a4: { id: 'a4', label: 'A4', widthPt: 595.28, heightPt: 841.89, marginMm: 10 },
    '4r': { id: '4r', label: '4R', widthPt: 288, heightPt: 432, marginMm: 6 },
};

export function init() {
    const root = document.querySelector('[data-tool="pas-foto"]');

    if (!root) {
        return;
    }

    const $ = (selector) => root.querySelector(selector);

    const sizeButtons = Array.from(root.querySelectorAll('.pf-size-button'));
    const sizeInfo = $('#pf-size-info');
    const dropzone = $('#pf-dropzone');
    const input = $('#pf-input');
    const status = $('#pf-status');
    const editor = $('#pf-editor');
    const cropHost = $('#pf-crop-host');
    const cropImage = $('#pf-crop-image');
    const guideToggle = $('#pf-guide-toggle');
    const rotateLeft = $('#pf-rotate-left');
    const rotateRight = $('#pf-rotate-right');
    const zoomOut = $('#pf-zoom-out');
    const zoomIn = $('#pf-zoom-in');
    const applyButton = $('#pf-apply');
    const result = $('#pf-result');
    const resultImage = $('#pf-result-image');
    const resultInfo = $('#pf-result-info');
    const paperSelect = $('#pf-paper');
    const countSelect = $('#pf-count');
    const cutLines = $('#pf-cut-lines');
    const sheetInfo = $('#pf-sheet-info');
    const downloadJpg = $('#pf-download-jpg');
    const downloadPdf = $('#pf-download-pdf');
    const printButton = $('#pf-print');
    const resetButton = $('#pf-reset');
    const exportStatus = $('#pf-export-status');

    const state = {
        sizeId: '3x4',
        photoFile: null,
        preparedBlob: null,
        cropObjectUrl: null,
        resultBlob: null,
        resultUrl: null,
        cropper: null,
        cropperReady: false,
        guideEl: null,
        lowQuality: false,
        busy: false,
        loadToken: 0,
    };

    const selectedSize = () => SIZES[state.sizeId] || SIZES['3x4'];
    const selectedPaper = () => PAPERS[paperSelect?.value] || PAPERS.a4;

    const setPageStatus = (message, value = 'info') => setStatus(status, message, value);
    const setExportStatus = (message, value = 'info') => setStatus(exportStatus, message, value);

    const loadImage = (url) => new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('Gambar tidak dapat dibaca.'));
        image.src = url;
    });

    const canvasToBlob = (canvas, type, quality) => new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (blob) {
                resolve(blob);
                return;
            }

            reject(new Error('Gagal mengolah gambar.'));
        }, type, quality);
    });

    const photoName = (extension) => `${sanitizeFilename(`pas-foto-${state.sizeId}`, 'pas-foto')}.${extension}`;

    const computeCapacity = () => {
        const paper = selectedPaper();
        const size = selectedSize();
        const marginPt = paper.marginMm * MM_TO_PT;
        const gapPt = GAP_MM * MM_TO_PT;
        const photoWidth = size.widthCm * 10 * MM_TO_PT;
        const photoHeight = size.heightCm * 10 * MM_TO_PT;
        const availableWidth = paper.widthPt - marginPt * 2;
        const availableHeight = paper.heightPt - marginPt * 2;
        const columns = Math.floor((availableWidth + gapPt) / (photoWidth + gapPt));
        const rows = Math.floor((availableHeight + gapPt) / (photoHeight + gapPt));

        return Math.max(0, columns) * Math.max(0, rows);
    };

    const updateSizeUI = () => {
        const size = selectedSize();

        sizeButtons.forEach((button) => {
            const active = button.dataset.size === state.sizeId;

            button.classList.toggle('border-slate-300', !active);
            button.classList.toggle('dark:border-slate-700', !active);
            button.classList.toggle('border-[#0096c7]', active);
            button.classList.toggle('ring-1', active);
            button.classList.toggle('ring-[#0096c7]', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        if (sizeInfo) {
            sizeInfo.textContent = `${size.label} · ${size.widthPx}×${size.heightPx} PX`;
        }
    };

    const updateSheetInfo = () => {
        if (!sheetInfo) {
            return;
        }

        const paper = selectedPaper();
        const size = selectedSize();
        const capacity = computeCapacity();

        sheetInfo.textContent = capacity > 0
            ? `Kertas ${paper.label} muat hingga ${capacity} foto ${size.label} (300 DPI).`
            : `Ukuran ${size.label} tidak muat di kertas ${paper.label}.`;
    };

    const updateActions = () => {
        const hasResult = Boolean(state.resultBlob);
        const busy = state.busy;

        [downloadJpg, downloadPdf, printButton].forEach((element) => {
            if (element) {
                element.disabled = busy || !hasResult;
            }
        });

        [applyButton, rotateLeft, rotateRight, zoomIn, zoomOut, resetButton].forEach((element) => {
            if (element) {
                element.disabled = busy;
            }
        });

        sizeButtons.forEach((button) => {
            button.disabled = busy;
        });
    };

    const setBusy = (busy) => {
        state.busy = busy;
        updateActions();
    };

    const destroyCropper = () => {
        if (state.cropper) {
            state.cropper.destroy();
            state.cropper = null;
        }

        state.cropperReady = false;
        state.guideEl = null;
    };

    const attachFaceGuide = () => {
        const container = state.cropper?.container
            || cropHost?.querySelector('.cropper-container')
            || cropImage?.closest('.cropper-container');
        const cropBox = state.cropper?.cropBox
            || container?.querySelector('.cropper-crop-box');

        if (!cropBox) {
            return;
        }

        cropBox.querySelector('.pf-face-guide')?.remove();

        const guide = document.createElement('div');
        guide.className = 'pf-face-guide';

        const head = document.createElement('div');
        head.className = 'pf-face-guide__head';

        const eyes = document.createElement('div');
        eyes.className = 'pf-face-guide__eyes';

        const chin = document.createElement('div');
        chin.className = 'pf-face-guide__chin';

        guide.append(head, eyes, chin);
        guide.classList.toggle('hidden', !guideToggle?.checked);
        cropBox.appendChild(guide);
        state.guideEl = guide;
    };

    const createCropper = () => {
        if (!cropImage || !cropImage.complete || !cropImage.naturalWidth) {
            return;
        }

        destroyCropper();
        editor?.classList.remove('hidden');

        const size = selectedSize();

        try {
            state.cropper = new Cropper(cropImage, {
                aspectRatio: size.widthPx / size.heightPx,
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.9,
                responsive: true,
                background: false,
                guides: true,
                highlight: false,
                checkOrientation: true,
                toggleDragModeOnDblclick: false,
                ready() {
                    state.cropperReady = true;
                    attachFaceGuide();
                    editor?.classList.remove('hidden');
                    setPageStatus(
                        state.lowQuality
                            ? `Foto siap, tetapi resolusinya rendah. Untuk hasil cetak terbaik gunakan foto minimal ${MIN_QUALITY_DIMENSION} px.`
                            : `Foto siap. Atur crop ${size.label}, lalu klik Gunakan Foto.`,
                        state.lowQuality ? 'warning' : 'success'
                    );
                },
            });
        } catch (error) {
            console.error(error);
            setPageStatus('Gagal menyiapkan crop. Coba upload ulang foto.', 'error');
        }
    };

    const clearResult = () => {
        if (state.resultUrl) {
            URL.revokeObjectURL(state.resultUrl);
            state.resultUrl = null;
        }

        state.resultBlob = null;
        result?.classList.add('hidden');
        resultImage?.removeAttribute('src');
        setExportStatus('', 'info');
        updateActions();
    };

    const preparePhoto = async (file) => {
        const token = ++state.loadToken;
        let url = URL.createObjectURL(file);
        let blob = file;

        try {
            const image = await loadImage(url);
            const width = image.naturalWidth || image.width;
            const height = image.naturalHeight || image.height;
            const maxSide = Math.max(width, height);

            if (maxSide > MAX_WORK_DIMENSION) {
                const scale = MAX_WORK_DIMENSION / maxSide;
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(width * scale));
                canvas.height = Math.max(1, Math.round(height * scale));

                const context = canvas.getContext('2d');

                if (!context) {
                    throw new Error('Canvas tidak tersedia di browser ini.');
                }

                context.imageSmoothingEnabled = true;
                context.imageSmoothingQuality = 'high';
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(image, 0, 0, canvas.width, canvas.height);
                blob = await canvasToBlob(canvas, 'image/jpeg', 0.95);
                canvas.width = 0;
                canvas.height = 0;
                URL.revokeObjectURL(url);
                url = URL.createObjectURL(blob);
            }

            if (token !== state.loadToken) {
                URL.revokeObjectURL(url);
                return null;
            }

            if (state.cropObjectUrl) {
                URL.revokeObjectURL(state.cropObjectUrl);
            }

            state.cropObjectUrl = url;
            state.preparedBlob = blob;
            state.photoFile = file;
            state.lowQuality = width < MIN_QUALITY_DIMENSION || height < MIN_QUALITY_DIMENSION;

            return { url, width, height };
        } catch (error) {
            URL.revokeObjectURL(url);
            throw error;
        }
    };

    const handlePhoto = async (file) => {
        if (!file || state.busy) {
            return;
        }

        if (!ACCEPTED_TYPES.includes(file.type)) {
            const isHeic = /\.(heic|heif)$/i.test(file.name) || ['image/heic', 'image/heif'].includes(file.type);
            setPageStatus(
                isHeic
                    ? 'Format HEIC/HEIF belum didukung di tool ini. Konversi dulu ke JPG.'
                    : 'File harus berupa gambar JPG, PNG, atau WebP.',
                'error'
            );
            return;
        }

        if (file.size > MAX_FILE_BYTES) {
            setPageStatus('Ukuran foto maksimal 15 MB.', 'error');
            return;
        }

        clearResult();
        setPageStatus('Menyiapkan foto...', 'info');

        try {
            const prepared = await preparePhoto(file);

            if (!prepared) {
                return;
            }

            if (cropImage) {
                cropImage.src = prepared.url;
            }

            setPageStatus(`Foto dimuat: ${file.name} (${formatBytes(file.size)}).`, 'info');
        } catch (error) {
            console.error(error);
            setPageStatus(error.message || 'Gagal memuat foto.', 'error');
        }
    };

    const handleSizeChange = (sizeId) => {
        if (state.busy || !SIZES[sizeId] || state.sizeId === sizeId) {
            return;
        }

        state.sizeId = sizeId;
        updateSizeUI();
        updateSheetInfo();
        clearResult();

        if (state.cropObjectUrl && cropImage) {
            createCropper();
            setPageStatus(`Ukuran diubah ke ${selectedSize().label}. Atur crop lalu klik Gunakan Foto.`, 'info');
        }
    };

    const applyCrop = async () => {
        if (state.busy) {
            return;
        }

        if (!state.cropper || !state.cropperReady) {
            setPageStatus('Upload dan atur crop foto terlebih dahulu.', 'error');
            return;
        }

        const size = selectedSize();
        const canvas = state.cropper.getCroppedCanvas({
            width: size.widthPx,
            height: size.heightPx,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high',
        });

        if (!canvas) {
            setPageStatus('Area crop belum siap. Coba atur ulang.', 'error');
            return;
        }

        setBusy(true);
        setPageStatus('Membuat hasil pas foto...', 'info');

        try {
            const output = document.createElement('canvas');
            output.width = size.widthPx;
            output.height = size.heightPx;

            const context = output.getContext('2d');

            if (!context) {
                throw new Error('Canvas tidak tersedia di browser ini.');
            }

            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, output.width, output.height);
            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';
            context.drawImage(canvas, 0, 0, output.width, output.height);

            const blob = await canvasToBlob(output, 'image/jpeg', 0.95);
            output.width = 0;
            output.height = 0;
            canvas.width = 0;
            canvas.height = 0;

            if (state.resultUrl) {
                URL.revokeObjectURL(state.resultUrl);
            }

            state.resultBlob = blob;
            state.resultUrl = URL.createObjectURL(blob);

            if (resultImage) {
                resultImage.src = state.resultUrl;
            }

            if (resultInfo) {
                resultInfo.textContent = `${size.label} · ${size.widthPx} × ${size.heightPx} px · 300 DPI`;
            }

            result?.classList.remove('hidden');
            setPageStatus('Pas foto siap. Unduh JPG atau buat lembar cetak PDF.', 'success');
            setExportStatus('', 'info');
            updateSheetInfo();
            updateActions();
            result?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        } catch (error) {
            console.error(error);
            setPageStatus(error.message || 'Gagal membuat pas foto.', 'error');
        } finally {
            setBusy(false);
        }
    };

    const generateSheet = async () => {
        if (!state.resultBlob) {
            throw new Error('Buat hasil pas foto terlebih dahulu.');
        }

        const size = selectedSize();
        const paper = selectedPaper();
        const capacity = computeCapacity();

        if (capacity <= 0) {
            throw new Error(`Ukuran ${size.label} tidak muat di kertas ${paper.label}.`);
        }

        const requested = Math.max(1, Number(countSelect?.value) || 4);
        const count = Math.min(requested, capacity);
        const pdf = await PDFDocument.create();
        const imageBytes = new Uint8Array(await state.resultBlob.arrayBuffer());
        const image = await pdf.embedJpg(imageBytes);
        const page = pdf.addPage([paper.widthPt, paper.heightPt]);

        const marginPt = paper.marginMm * MM_TO_PT;
        const gapPt = GAP_MM * MM_TO_PT;
        const photoWidth = size.widthCm * 10 * MM_TO_PT;
        const photoHeight = size.heightCm * 10 * MM_TO_PT;
        const availableWidth = paper.widthPt - marginPt * 2;
        const availableHeight = paper.heightPt - marginPt * 2;
        const columns = Math.max(1, Math.floor((availableWidth + gapPt) / (photoWidth + gapPt)));
        const rows = Math.ceil(count / columns);
        const gridHeight = rows * photoHeight + (rows - 1) * gapPt;
        const startTop = (paper.heightPt - gridHeight) / 2;

        for (let index = 0; index < count; index += 1) {
            const column = index % columns;
            const row = Math.floor(index / columns);
            const itemsInRow = Math.min(columns, count - row * columns);
            const rowWidth = itemsInRow * photoWidth + (itemsInRow - 1) * gapPt;
            const rowStartX = (paper.widthPt - rowWidth) / 2;
            const x = rowStartX + column * (photoWidth + gapPt);
            const top = startTop + row * (photoHeight + gapPt);
            const y = paper.heightPt - top - photoHeight;

            page.drawImage(image, { x, y, width: photoWidth, height: photoHeight });

            if (cutLines?.checked) {
                page.drawRectangle({
                    x,
                    y,
                    width: photoWidth,
                    height: photoHeight,
                    borderColor: rgb(0.72, 0.72, 0.72),
                    borderWidth: 0.5,
                });
            }
        }

        const bytes = await pdf.save();
        const blob = new Blob([bytes], { type: 'application/pdf' });

        return { blob, count, requested, paper };
    };

    const handleSheetExport = async (print) => {
        if (state.busy || !state.resultBlob) {
            return;
        }

        const printWindow = print ? window.open('', '_blank') : null;

        setBusy(true);
        setExportStatus('Menyiapkan lembar PDF...', 'info');

        try {
            const { blob, count, requested, paper } = await generateSheet();
            const clamped = count < requested;
            const suffix = clamped ? ` Kertas ${paper.label} hanya muat ${count} foto.` : '';

            if (print) {
                if (printWindow) {
                    const url = URL.createObjectURL(blob);
                    printWindow.location.href = url;
                    window.setTimeout(() => URL.revokeObjectURL(url), 60000);
                    setExportStatus(`PDF dibuka di tab baru. Tekan Ctrl/Cmd+P untuk mencetak.${suffix}`, clamped ? 'warning' : 'success');
                } else {
                    downloadBlob(blob, `${sanitizeFilename(`pas-foto-${state.sizeId}-lembar-${paper.id}`, 'pas-foto')}.pdf`);
                    setExportStatus(`Popup diblokir. PDF diunduh; buka lalu tekan Ctrl/Cmd+P.${suffix}`, 'warning');
                }
            } else {
                downloadBlob(blob, `${sanitizeFilename(`pas-foto-${state.sizeId}-lembar-${paper.id}`, 'pas-foto')}.pdf`);
                setExportStatus(`PDF siap (${formatBytes(blob.size)}) · ${count} foto per lembar.${suffix}`, clamped ? 'warning' : 'success');
            }
        } catch (error) {
            console.error(error);
            printWindow?.close();
            setExportStatus(error.message || 'Gagal membuat lembar PDF.', 'error');
        } finally {
            setBusy(false);
        }
    };

    const resetAll = () => {
        if (state.busy) {
            return;
        }

        state.loadToken += 1;
        destroyCropper();

        if (state.cropObjectUrl) {
            URL.revokeObjectURL(state.cropObjectUrl);
            state.cropObjectUrl = null;
        }

        clearResult();

        state.photoFile = null;
        state.preparedBlob = null;
        state.lowQuality = false;
        state.resultBlob = null;

        cropImage?.removeAttribute('src');
        editor?.classList.add('hidden');
        result?.classList.add('hidden');

        if (input) {
            input.value = '';
        }

        setPageStatus('', 'info');
        setExportStatus('', 'info');
        updateSizeUI();
        updateSheetInfo();
        updateActions();
    };

    const downloadResult = () => {
        if (!state.resultBlob) {
            return;
        }

        downloadBlob(state.resultBlob, photoName('jpg'));
        setExportStatus('JPG diunduh.', 'success');
    };

    sizeButtons.forEach((button) => {
        button.addEventListener('click', () => handleSizeChange(button.dataset.size));
    });

    bindDropzone(dropzone, input, (files) => handlePhoto(files[0]));

    cropImage?.addEventListener('load', () => {
        if (state.cropObjectUrl) {
            createCropper();
        }
    });

    cropImage?.addEventListener('error', () => {
        setPageStatus('Gagal memuat foto. Pastikan file gambar valid.', 'error');
        editor?.classList.add('hidden');
    });

    guideToggle?.addEventListener('change', () => {
        state.guideEl?.classList.toggle('hidden', !guideToggle.checked);
    });

    rotateLeft?.addEventListener('click', () => state.cropper?.rotate(-90));
    rotateRight?.addEventListener('click', () => state.cropper?.rotate(90));
    zoomOut?.addEventListener('click', () => state.cropper?.zoom(-0.1));
    zoomIn?.addEventListener('click', () => state.cropper?.zoom(0.1));
    applyButton?.addEventListener('click', applyCrop);
    downloadJpg?.addEventListener('click', downloadResult);
    downloadPdf?.addEventListener('click', () => handleSheetExport(false));
    printButton?.addEventListener('click', () => handleSheetExport(true));
    resetButton?.addEventListener('click', resetAll);
    paperSelect?.addEventListener('change', updateSheetInfo);

    updateSizeUI();
    updateSheetInfo();
    updateActions();
}
