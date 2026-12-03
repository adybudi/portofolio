import { PDFDocument } from 'pdf-lib';
import { bindDropzone, downloadBlob, formatBytes, sanitizeFilename, setStatus } from './shared.js';

const MAX_FILES = 50;
const MAX_FILE_BYTES = 20 * 1024 * 1024;
const MAX_TOTAL_BYTES = 200 * 1024 * 1024;
const MAX_WORK_DIMENSION = 3000;
const MAX_WORK_PIXELS = 40_000_000;
const MAX_THUMB_SIZE = 120;
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MM_TO_PT = 72 / 25.4;

const PAPERS = {
    a4: [595.28, 841.89],
    letter: [612, 792],
    legal: [612, 1008],
};

export function init() {
    const root = document.querySelector('[data-tool="image-to-pdf"]');

    if (!root) {
        return;
    }

    const $ = (selector) => root.querySelector(selector);

    const input = $('#i2p-input');
    const dropzone = $('#i2p-dropzone');
    const transition = $('#i2p-progress');
    const progressBar = $('#i2p-progress-bar');
    const progressText = $('#i2p-progress-text');
    const summary = $('#i2p-summary');
    const status = $('#i2p-status');
    const listCard = $('#i2p-list-card');
    const list = $('#i2p-list');
    const empty = $('#i2p-empty');
    const clearButton = $('#i2p-clear');
    const settings = $('#i2p-settings');
    const paperSelect = $('#i2p-paper');
    const orientationSelect = $('#i2p-orientation');
    const marginSelect = $('#i2p-margin');
    const downloadButton = $('#i2p-download');
    const exportStatus = $('#i2p-export-status');

    const state = {
        items: [],
        busy: false,
        sequence: 0,
    };

    const setStatusNode = (message, value = 'info') => setStatus(status, message, value);
    const setExportStatus = (message, value = 'info') => setStatus(exportStatus, message, value);

    const totalOriginalBytes = () => state.items.reduce((sum, item) => sum + item.originalSize, 0);

    const loadImage = (url) => new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('Gambar tidak dapat dibaca.'));
        image.src = url;
    });

    const loadImageFromBlob = async (blob) => {
        const url = URL.createObjectURL(blob);

        try {
            return await loadImage(url);
        } finally {
            URL.revokeObjectURL(url);
        }
    };

    const canvasToBlob = (canvas, type, quality) => new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (blob) {
                resolve(blob);
                return;
            }

            reject(new Error('Gagal mengolah gambar.'));
        }, type, quality);
    });

    const decodeFile = async (file) => {
        if ('createImageBitmap' in window) {
            try {
                const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });

                return {
                    source: bitmap,
                    width: bitmap.width,
                    height: bitmap.height,
                    cleanup: () => bitmap.close?.(),
                };
            } catch (error) {
                // Fall through to <img> decoding.
            }
        }

        const url = URL.createObjectURL(file);

        try {
            const image = await loadImage(url);

            return {
                source: image,
                width: image.naturalWidth,
                height: image.naturalHeight,
                cleanup: () => URL.revokeObjectURL(url),
            };
        } catch (error) {
            URL.revokeObjectURL(url);
            throw new Error('Gambar tidak dapat dibaca.');
        }
    };

    const makeThumbnail = (canvas) => {
        const scale = Math.min(1, MAX_THUMB_SIZE / Math.max(canvas.width, canvas.height));
        const thumb = document.createElement('canvas');
        thumb.width = Math.max(1, Math.round(canvas.width * scale));
        thumb.height = Math.max(1, Math.round(canvas.height * scale));

        const context = thumb.getContext('2d');

        if (!context) {
            return '';
        }

        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, thumb.width, thumb.height);
        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';
        context.drawImage(canvas, 0, 0, thumb.width, thumb.height);

        const url = thumb.toDataURL('image/jpeg', 0.72);
        thumb.width = 0;
        thumb.height = 0;

        return url;
    };

    const normalizeFile = async (file) => {
        const decoded = await decodeFile(file);

        try {
            let width = decoded.width;
            let height = decoded.height;

            if (!width || !height) {
                throw new Error('Dimensi gambar tidak valid.');
            }

            let scale = Math.min(1, MAX_WORK_DIMENSION / Math.max(width, height));

            if (width * height * scale * scale > MAX_WORK_PIXELS) {
                scale *= Math.sqrt(MAX_WORK_PIXELS / (width * height * scale * scale));
            }

            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(width * scale));
            canvas.height = Math.max(1, Math.round(height * scale));

            const context = canvas.getContext('2d');

            if (!context) {
                throw new Error('Canvas tidak tersedia di browser ini.');
            }

            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';
            context.drawImage(decoded.source, 0, 0, canvas.width, canvas.height);

            const mime = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
            const blob = await canvasToBlob(canvas, mime, mime === 'image/jpeg' ? 0.92 : undefined);
            const thumbUrl = makeThumbnail(canvas);
            const normalizedWidth = canvas.width;
            const normalizedHeight = canvas.height;

            canvas.width = 0;
            canvas.height = 0;
            state.sequence += 1;

            return {
                id: `i2p-${Date.now()}-${state.sequence}`,
                name: file.name,
                originalSize: file.size,
                blob,
                mime,
                width: normalizedWidth,
                height: normalizedHeight,
                rotation: 0,
                thumbUrl,
            };
        } finally {
            decoded.cleanup?.();
        }
    };

    const rotatedSize = (item) => {
        const swapped = item.rotation % 180 !== 0;

        return {
            width: swapped ? item.height : item.width,
            height: swapped ? item.width : item.height,
        };
    };

    const drawRotated = (context, image, width, height, rotation, targetWidth, targetHeight) => {
        context.save();

        if (rotation === 90) {
            context.translate(targetWidth, 0);
            context.rotate(Math.PI / 2);
        } else if (rotation === 180) {
            context.translate(targetWidth, targetHeight);
            context.rotate(Math.PI);
        } else if (rotation === 270) {
            context.translate(0, targetHeight);
            context.rotate(-Math.PI / 2);
        }

        context.drawImage(image, 0, 0, width, height);
        context.restore();
    };

    const refreshThumbnail = async (item) => {
        const image = await loadImageFromBlob(item.blob);
        const size = rotatedSize(item);
        const scale = Math.min(1, MAX_THUMB_SIZE / Math.max(size.width, size.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(size.width * scale));
        canvas.height = Math.max(1, Math.round(size.height * scale));

        const context = canvas.getContext('2d');

        if (!context) {
            return;
        }

        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';
        drawRotated(
            context,
            image,
            item.width * scale,
            item.height * scale,
            item.rotation,
            canvas.width,
            canvas.height
        );

        item.thumbUrl = canvas.toDataURL('image/jpeg', 0.72);
        canvas.width = 0;
        canvas.height = 0;
    };

    const renderRow = (item, index) => {
        const row = document.createElement('li');
        row.className = 'flex items-center gap-3 border border-slate-200 dark:border-slate-800 bg-white dark:bg-[#131924] p-3';

        const thumb = document.createElement('img');
        thumb.src = item.thumbUrl;
        thumb.alt = `Thumbnail ${item.name}`;
        thumb.className = 'h-16 w-16 shrink-0 border border-slate-200 bg-white object-contain dark:border-slate-800';

        const info = document.createElement('div');
        info.className = 'min-w-0 flex-1';

        const name = document.createElement('p');
        name.className = 'truncate text-sm font-semibold text-heading';
        name.textContent = item.name;

        const meta = document.createElement('p');
        meta.className = 'mt-0.5 text-[11px] font-mono text-subtext';
        meta.textContent = `${item.width} × ${item.height} · ${formatBytes(item.blob.size)}${item.rotation ? ` · rotasi ${item.rotation}°` : ''}`;

        info.append(name, meta);

        const actions = document.createElement('div');
        actions.className = 'flex shrink-0 flex-wrap items-center justify-end gap-1';

        const buttonClass = 'h-8 min-w-8 border border-slate-200 dark:border-slate-700 px-2 text-[10px] font-bold text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40';

        const makeButton = (label, ariaLabel, handler, disabled) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.setAttribute('aria-label', ariaLabel);
            button.title = ariaLabel;
            button.className = buttonClass;
            button.disabled = disabled || state.busy;
            button.addEventListener('click', handler);
            actions.appendChild(button);
        };

        makeButton('↑', 'Naikkan urutan', () => moveItem(item.id, -1), index === 0);
        makeButton('↓', 'Turunkan urutan', () => moveItem(item.id, 1), index === state.items.length - 1);
        makeButton('⟲', 'Putar ke kiri', () => rotateItem(item.id, -90), false);
        makeButton('⟳', 'Putar ke kanan', () => rotateItem(item.id, 90), false);
        makeButton('✕', 'Hapus gambar', () => deleteItem(item.id), false);

        row.append(thumb, info, actions);

        return row;
    };

    const updateUiState = () => {
        const count = state.items.length;

        if (summary) {
            summary.textContent = count
                ? `${count} gambar · ${formatBytes(totalOriginalBytes())}`
                : 'Belum ada gambar.';
        }

        listCard?.classList.toggle('hidden', count === 0);
        settings?.classList.toggle('hidden', count === 0);
        empty?.classList.toggle('hidden', count > 0);

        if (downloadButton) {
            downloadButton.disabled = state.busy || count === 0;
        }

        if (clearButton) {
            clearButton.disabled = state.busy || count === 0;
        }

        [paperSelect, orientationSelect, marginSelect].forEach((element) => {
            if (element) {
                element.disabled = state.busy;
            }
        });
    };

    const renderList = () => {
        if (!list) {
            return;
        }

        list.replaceChildren();
        state.items.forEach((item, index) => list.appendChild(renderRow(item, index)));
        updateUiState();
    };

    const setBusy = (busy) => {
        state.busy = busy;
        renderList();
    };

    const setProgress = (done, total) => {
        const percent = total > 0 ? Math.round((done / total) * 100) : 0;

        if (progressBar) {
            progressBar.style.width = `${percent}%`;
        }

        if (progressText) {
            progressText.textContent = `${done} / ${total}`;
        }
    };

    const handleFiles = async (fileList) => {
        if (state.busy) {
            return;
        }

        const files = Array.from(fileList || []);

        if (!files.length) {
            return;
        }

        const accepted = [];
        const skipped = [];
        let runningTotal = totalOriginalBytes();

        files.forEach((file) => {
            if (state.items.length + accepted.length >= MAX_FILES) {
                skipped.push(`${file.name} (maks ${MAX_FILES} gambar)`);
                return;
            }

            if (!ACCEPTED_TYPES.includes(file.type)) {
                skipped.push(`${file.name} (format)`);
                return;
            }

            if (file.size > MAX_FILE_BYTES) {
                skipped.push(`${file.name} (lebih dari 20 MB)`);
                return;
            }

            if (runningTotal + file.size > MAX_TOTAL_BYTES) {
                skipped.push(`${file.name} (total melebihi 200 MB)`);
                return;
            }

            runningTotal += file.size;
            accepted.push(file);
        });

        if (!accepted.length) {
            setStatusNode(skipped.length ? `Tidak ada file yang bisa diproses. ${skipped.slice(0, 3).join(', ')}` : 'Pilih gambar terlebih dahulu.', 'error');
            return;
        }

        setBusy(true);
        transition?.classList.remove('hidden');
        setProgress(0, accepted.length);
        setStatusNode(`Memproses ${accepted.length} gambar...`, 'info');

        const errors = [];

        try {
            for (let index = 0; index < accepted.length; index += 1) {
                const file = accepted[index];

                setStatusNode(`Memproses ${index + 1} dari ${accepted.length}: ${file.name}`, 'info');

                try {
                    const item = await normalizeFile(file);
                    state.items.push(item);
                    renderList();
                } catch (error) {
                    console.error(error);
                    errors.push(`${file.name}: ${error.message || 'gagal'}`);
                }

                setProgress(index + 1, accepted.length);
                await new Promise((resolve) => window.setTimeout(resolve, 0));
            }
        } finally {
            setBusy(false);
            transition?.classList.add('hidden');
        }

        if (!state.items.length) {
            setStatusNode(errors[0] || 'Tidak ada gambar yang berhasil diproses.', 'error');
            return;
        }

        const messages = [`${state.items.length} gambar siap.`];

        if (skipped.length) {
            messages.push(`${skipped.length} file dilewati.`);
        }

        if (errors.length) {
            messages.push(`${errors.length} gambar gagal.`);
        }

        setStatusNode(messages.join(' '), skipped.length || errors.length ? 'warning' : 'success');
    };

    const moveItem = (id, delta) => {
        const index = state.items.findIndex((item) => item.id === id);

        if (index < 0 || state.busy) {
            return;
        }

        const nextIndex = index + delta;

        if (nextIndex < 0 || nextIndex >= state.items.length) {
            return;
        }

        const [item] = state.items.splice(index, 1);
        state.items.splice(nextIndex, 0, item);
        renderList();
        setStatusNode(`Gambar dipindah ke posisi ${nextIndex + 1}.`, 'success');
    };

    const rotateItem = async (id, delta) => {
        const item = state.items.find((entry) => entry.id === id);

        if (!item || state.busy) {
            return;
        }

        item.rotation = ((item.rotation + delta) % 360 + 360) % 360;
        setBusy(true);
        setStatusNode('Memperbarui pratinjau rotasi...', 'info');

        try {
            await refreshThumbnail(item);
            setStatusNode(`Gambar diputar ke ${item.rotation}°.`, 'success');
        } catch (error) {
            console.error(error);
            setStatusNode('Rotasi tersimpan, tetapi pratinjau gagal diperbarui.', 'warning');
        } finally {
            setBusy(false);
        }
    };

    const deleteItem = (id) => {
        if (state.busy) {
            return;
        }

        const index = state.items.findIndex((item) => item.id === id);

        if (index < 0) {
            return;
        }

        state.items.splice(index, 1);
        renderList();
        setStatusNode('Gambar dihapus.', 'warning');
    };

    const resetAll = () => {
        if (state.busy) {
            return;
        }

        state.items = [];

        if (input) {
            input.value = '';
        }

        renderList();
        setStatusNode('', 'info');
        setExportStatus('', 'info');
        setProgress(0, 0);
        transition?.classList.add('hidden');
    };

    const rotatedBlob = async (item) => {
        if (item.rotation === 0) {
            return { blob: item.blob, width: item.width, height: item.height };
        }

        const image = await loadImageFromBlob(item.blob);
        const size = rotatedSize(item);
        const canvas = document.createElement('canvas');
        canvas.width = size.width;
        canvas.height = size.height;

        const context = canvas.getContext('2d');

        if (!context) {
            throw new Error('Canvas tidak tersedia di browser ini.');
        }

        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';
        drawRotated(context, image, item.width, item.height, item.rotation, canvas.width, canvas.height);

        const blob = await canvasToBlob(canvas, item.mime, item.mime === 'image/jpeg' ? 0.92 : undefined);
        canvas.width = 0;
        canvas.height = 0;

        return { blob, width: size.width, height: size.height };
    };

    const pageLayout = (width, height) => {
        const marginMm = Number(marginSelect?.value) || 0;
        const marginPt = (marginMm / 25.4) * 72;
        const paper = paperSelect?.value || 'a4';
        const orientation = orientationSelect?.value || 'auto';
        let pageWidth;
        let pageHeight;

        if (paper === 'fit') {
            pageWidth = width * 0.75 + marginPt * 2;
            pageHeight = height * 0.75 + marginPt * 2;

            if (orientation === 'portrait' && pageWidth > pageHeight) {
                [pageWidth, pageHeight] = [pageHeight, pageWidth];
            } else if (orientation === 'landscape' && pageWidth < pageHeight) {
                [pageWidth, pageHeight] = [pageHeight, pageWidth];
            } else if (orientation === 'auto' && width > height && pageWidth < pageHeight) {
                [pageWidth, pageHeight] = [pageHeight, pageWidth];
            }
        } else {
            const [baseWidth, baseHeight] = PAPERS[paper] || PAPERS.a4;
            const landscape = orientation === 'landscape'
                || (orientation === 'auto' && width > height);

            pageWidth = landscape ? baseHeight : baseWidth;
            pageHeight = landscape ? baseWidth : baseHeight;
        }

        const availableWidth = Math.max(1, pageWidth - marginPt * 2);
        const availableHeight = Math.max(1, pageHeight - marginPt * 2);
        const scale = Math.min(availableWidth / width, availableHeight / height);
        const drawWidth = width * scale;
        const drawHeight = height * scale;
        const x = (pageWidth - drawWidth) / 2;
        const y = (pageHeight - drawHeight) / 2;

        return { pageWidth, pageHeight, drawWidth, drawHeight, x, y };
    };

    const downloadPdf = async () => {
        if (state.busy || !state.items.length) {
            return;
        }

        setBusy(true);
        setExportStatus('Menyiapkan PDF...', 'info');

        try {
            const pdf = await PDFDocument.create();
            const errors = [];

            for (let index = 0; index < state.items.length; index += 1) {
                const item = state.items[index];

                try {
                    const rotated = await rotatedBlob(item);
                    const bytes = new Uint8Array(await rotated.blob.arrayBuffer());
                    const image = rotated.blob.type === 'image/png'
                        ? await pdf.embedPng(bytes)
                        : await pdf.embedJpg(bytes);
                    const layout = pageLayout(rotated.width, rotated.height);
                    const page = pdf.addPage([layout.pageWidth, layout.pageHeight]);

                    page.drawImage(image, {
                        x: layout.x,
                        y: layout.y,
                        width: layout.drawWidth,
                        height: layout.drawHeight,
                    });
                } catch (error) {
                    console.error(error);
                    errors.push(`${item.name}: ${error.message || 'gagal'}`);
                }

                setExportStatus(`Menyusun halaman ${index + 1} dari ${state.items.length}...`, 'info');
                await new Promise((resolve) => window.setTimeout(resolve, 0));
            }

            if (pdf.getPageCount() === 0) {
                throw new Error(errors[0] || 'Tidak ada gambar yang bisa dimasukkan ke PDF.');
            }

            const bytes = await pdf.save();
            const now = new Date();
            const pad = (value) => String(value).padStart(2, '0');
            const stamp = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}-${pad(now.getHours())}${pad(now.getMinutes())}`;
            const base = sanitizeFilename(`gambar-ke-pdf-${stamp}`, 'gambar-ke-pdf');
            const blob = new Blob([bytes], { type: 'application/pdf' });

            downloadBlob(blob, `${base}.pdf`);
            setExportStatus(
                `PDF siap (${formatBytes(blob.size)}) · ${pdf.getPageCount()} halaman${errors.length ? ` · ${errors.length} gambar gagal` : ''}.`,
                errors.length ? 'warning' : 'success'
            );
        } catch (error) {
            console.error(error);
            setExportStatus(error.message || 'Gagal membuat PDF.', 'error');
        } finally {
            setBusy(false);
        }
    };

    bindDropzone(dropzone, input, handleFiles);

    clearButton?.addEventListener('click', resetAll);
    downloadButton?.addEventListener('click', downloadPdf);

    renderList();
}
