import JSZip from 'jszip';
import { bindDropzone, createButton, downloadBlob, formatBytes, sanitizeFilename, setStatus } from './shared.js';

const MAX_FILES = 30;
const MAX_FILE_BYTES = 25 * 1024 * 1024;
const MAX_TOTAL_BYTES = 300 * 1024 * 1024;
const MAX_OUTPUT_PIXELS = 40_000_000;
const MAX_DIMENSION = 10000;
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const FORMATS = {
    jpeg: { mime: 'image/jpeg', extension: 'jpg', label: 'JPG' },
    png: { mime: 'image/png', extension: 'png', label: 'PNG' },
    webp: { mime: 'image/webp', extension: 'webp', label: 'WebP' },
};

export function init() {
    const root = document.querySelector('[data-tool="image-converter"]');

    if (!root) {
        return;
    }

    const input = root.querySelector('#ic-input');
    const dropzone = root.querySelector('#ic-dropzone');
    const format = root.querySelector('#ic-format');
    const quality = root.querySelector('#ic-quality');
    const qualityValue = root.querySelector('#ic-quality-value');
    const resizeMode = root.querySelector('#ic-resize-mode');
    const maxWrap = root.querySelector('#ic-max-wrap');
    const maxDimension = root.querySelector('#ic-max-dimension');
    const percentWrap = root.querySelector('#ic-percent-wrap');
    const percent = root.querySelector('#ic-percent');
    const exactWrap = root.querySelector('#ic-exact-wrap');
    const widthInput = root.querySelector('#ic-width');
    const heightInput = root.querySelector('#ic-height');
    const keepRatio = root.querySelector('#ic-keep-ratio');
    const bgColor = root.querySelector('#ic-bg-color');
    const convertButton = root.querySelector('#ic-convert');
    const downloadAll = root.querySelector('#ic-download-all');
    const clearButton = root.querySelector('#ic-clear');
    const list = root.querySelector('#ic-list');
    const empty = root.querySelector('#ic-empty');
    const status = root.querySelector('#ic-status');
    const exportStatus = root.querySelector('#ic-export-status');
    const summary = root.querySelector('#ic-summary');
    const progressWrap = root.querySelector('#ic-progress-wrap');
    const progressBar = root.querySelector('#ic-progress-bar');

    const items = [];
    let busy = false;

    const setMainStatus = (message, value = 'info') => setStatus(status, message, value);
    const setExport = (message, value = 'info') => setStatus(exportStatus, message, value);
    const formatConfig = () => FORMATS[format?.value] || FORMATS.jpeg;
    const totalSize = () => items.reduce((sum, item) => sum + item.size, 0);
    const doneItems = () => items.filter((item) => item.status === 'done' && item.resultBlob);

    const setProgress = (value) => {
        const percentValue = Math.max(0, Math.min(100, Math.round(value)));
        progressWrap.classList.toggle('hidden', percentValue === 0);
        progressBar.style.width = `${percentValue}%`;
        progressWrap.setAttribute('aria-valuenow', String(percentValue));
    };

    const revokeResult = (item) => {
        if (item.resultUrl) {
            URL.revokeObjectURL(item.resultUrl);
            item.resultUrl = null;
        }
    };

    const outputName = (item, selectedFormat = formatConfig()) => {
        const base = sanitizeFilename(item.name.replace(/\.[^.]+$/, ''), 'gambar');
        return `${base}-converted.${selectedFormat.extension}`;
    };

    const render = () => {
        list.replaceChildren();
        empty.classList.toggle('hidden', items.length > 0);

        items.forEach((item, index) => {
            const row = document.createElement('li');
            row.className = 'flex items-center gap-3 border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-[#131924]';

            const thumbWrap = document.createElement('div');
            thumbWrap.className = 'flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-[#0b0f17]';

            if (item.resultUrl) {
                const thumb = document.createElement('img');
                thumb.className = 'ic-thumb';
                thumb.src = item.resultUrl;
                thumb.alt = `Preview ${item.name}`;
                thumbWrap.appendChild(thumb);
            } else {
                const label = document.createElement('span');
                label.className = 'text-xs font-bold uppercase text-subtext';
                label.textContent = 'IMG';
                thumbWrap.appendChild(label);
            }

            const info = document.createElement('div');
            info.className = 'min-w-0 flex-1';

            const name = document.createElement('p');
            name.className = 'truncate text-sm font-semibold text-heading';
            name.textContent = item.name;

            const meta = document.createElement('p');
            meta.className = 'mt-0.5 text-[11px] font-mono text-subtext';

            if (item.status === 'done') {
                meta.textContent = `${item.width}×${item.height} · ${formatBytes(item.size)} → ${item.resultWidth}×${item.resultHeight} · ${formatBytes(item.resultSize)}`;
            } else if (item.status === 'processing') {
                meta.textContent = `${formatBytes(item.size)} · memproses...`;
            } else if (item.status === 'error') {
                meta.textContent = item.error || 'Gagal memproses.';
            } else {
                meta.textContent = `${formatBytes(item.size)} · menunggu`;
            }

            info.append(name, meta);

            const actions = document.createElement('div');
            actions.className = 'flex shrink-0 items-center gap-1';

            if (item.status === 'done' && item.resultBlob) {
                const download = createButton('↓', `Unduh ${outputName(item, item.resultFormat)}`, 'h-8 w-8 border border-slate-200 text-xs font-bold text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] dark:border-slate-700');
                download.disabled = busy;
                download.addEventListener('click', () => downloadBlob(item.resultBlob, outputName(item, item.resultFormat)));
                actions.appendChild(download);
            }

            const remove = createButton('✕', `Hapus ${item.name}`, 'h-8 w-8 border border-slate-200 text-xs font-bold text-subtext transition-colors hover:border-rose-400 hover:text-rose-500 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700');
            remove.disabled = busy;
            remove.addEventListener('click', () => {
                revokeResult(item);
                items.splice(index, 1);
                render();
            });

            actions.appendChild(remove);
            row.append(thumbWrap, info, actions);
            list.appendChild(row);
        });

        if (summary) {
            summary.textContent = items.length ? `${items.length} gambar · ${formatBytes(totalSize())}` : 'Belum ada file.';
        }

        convertButton.disabled = busy || items.length === 0;
        clearButton.disabled = busy || items.length === 0;
        downloadAll.disabled = busy || doneItems().length === 0;
    };

    const setBusy = (value) => {
        busy = value;
        convertButton.disabled = value || items.length === 0;
        clearButton.disabled = value || items.length === 0;
        downloadAll.disabled = value || doneItems().length === 0;
        convertButton.textContent = value ? 'Memproses...' : 'Konversi semua';
        render();
    };

    const decode = async (file) => {
        try {
            const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
            return { source: bitmap, width: bitmap.width, height: bitmap.height, close: () => bitmap.close?.() };
        } catch (error) {
            const url = URL.createObjectURL(file);
            const image = new Image();

            try {
                image.src = url;
                await image.decode();
                return { source: image, width: image.naturalWidth, height: image.naturalHeight, close: () => URL.revokeObjectURL(url) };
            } catch (imageError) {
                URL.revokeObjectURL(url);
                throw imageError;
            }
        }
    };

    const targetSize = (width, height) => {
        const mode = resizeMode.value;
        let targetWidth = width;
        let targetHeight = height;
        let exact = false;

        if (mode === 'max') {
            const max = Math.max(1, Math.min(MAX_DIMENSION, Number(maxDimension.value) || 1920));
            const scale = Math.min(1, max / Math.max(width, height));
            targetWidth = width * scale;
            targetHeight = height * scale;
        } else if (mode === 'percent') {
            const scale = Math.max(10, Math.min(200, Number(percent.value) || 100)) / 100;
            targetWidth = width * scale;
            targetHeight = height * scale;
        } else if (mode === 'exact') {
            exact = true;
            targetWidth = Math.max(1, Math.min(MAX_DIMENSION, Number(widthInput.value) || 1));
            targetHeight = Math.max(1, Math.min(MAX_DIMENSION, Number(heightInput.value) || 1));
        }

        targetWidth = Math.max(1, Math.round(targetWidth));
        targetHeight = Math.max(1, Math.round(targetHeight));

        if (targetWidth * targetHeight > MAX_OUTPUT_PIXELS) {
            const scale = Math.sqrt(MAX_OUTPUT_PIXELS / (targetWidth * targetHeight));
            targetWidth = Math.max(1, Math.floor(targetWidth * scale));
            targetHeight = Math.max(1, Math.floor(targetHeight * scale));
        }

        return { width: targetWidth, height: targetHeight, exact };
    };

    const convertItem = async (item) => {
        item.status = 'processing';
        render();

        let decoded = null;

        try {
            decoded = await decode(item.file);
            item.width = decoded.width;
            item.height = decoded.height;
            const target = targetSize(decoded.width, decoded.height);
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');
            const selectedFormat = formatConfig();
            const keepAspect = selectedFormat.mime !== 'image/jpeg' || keepRatio.checked;

            canvas.width = target.width;
            canvas.height = target.height;

            if (selectedFormat.mime === 'image/jpeg' || target.exact) {
                context.fillStyle = bgColor.value || '#ffffff';
                context.fillRect(0, 0, target.width, target.height);
            }

            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';

            if (target.exact && keepRatio.checked) {
                const scale = Math.min(target.width / decoded.width, target.height / decoded.height);
                const drawWidth = decoded.width * scale;
                const drawHeight = decoded.height * scale;
                context.drawImage(decoded.source, (target.width - drawWidth) / 2, (target.height - drawHeight) / 2, drawWidth, drawHeight);
            } else {
                context.drawImage(decoded.source, 0, 0, target.width, target.height);
            }

            decoded.close();
            decoded = null;

            const qualityValueNumber = Math.min(100, Math.max(10, Number(quality.value) || 80)) / 100;
            let resultFormat = selectedFormat;
            let blob = await new Promise((resolve) => canvas.toBlob(resolve, selectedFormat.mime, qualityValueNumber));

            if (!blob && selectedFormat.mime === 'image/webp') {
                resultFormat = FORMATS.jpeg;
                blob = await new Promise((resolve) => canvas.toBlob(resolve, resultFormat.mime, qualityValueNumber));
                item.notice = 'WebP tidak didukung; hasil memakai JPG.';
            }

            if (!blob) {
                throw new Error('Gagal membuat hasil.');
            }

            revokeResult(item);
            item.resultBlob = blob;
            item.resultSize = blob.size;
            item.resultFormat = resultFormat;
            item.resultUrl = URL.createObjectURL(blob);
            item.resultWidth = target.width;
            item.resultHeight = target.height;
            item.status = 'done';

            canvas.width = 0;
            canvas.height = 0;
        } catch (error) {
            console.error(error);
            decoded?.close?.();
            item.status = 'error';
            item.error = error?.message || 'Gambar tidak valid atau tidak didukung.';
        }

        render();
    };

    const addFiles = (fileList) => {
        if (busy) {
            return;
        }

        const files = Array.from(fileList);
        const supported = files.filter((file) => {
            return ACCEPTED_TYPES.includes(file.type) || /\.(jpe?g|png|webp)$/i.test(file.name);
        });

        const total = supported.reduce((sum, file) => sum + file.size, 0);

        if (total > MAX_TOTAL_BYTES) {
            setMainStatus(`Total gambar melebihi ${formatBytes(MAX_TOTAL_BYTES)}.`, 'error');
            return;
        }

        const errors = [];

        supported.forEach((file) => {
            if (items.length >= MAX_FILES) {
                errors.push(`Maksimal ${MAX_FILES} gambar per sesi.`);
                return;
            }

            if (file.size > MAX_FILE_BYTES) {
                errors.push(`${file.name}: melebihi ${formatBytes(MAX_FILE_BYTES)}.`);
                return;
            }

            items.push({
                id: `ic-${Date.now()}-${items.length}`,
                file,
                name: file.name,
                size: file.size,
                status: 'pending',
                resultBlob: null,
                resultUrl: null,
                resultSize: 0,
                resultWidth: 0,
                resultHeight: 0,
                width: 0,
                height: 0,
                error: '',
                notice: '',
            });
        });

        files.filter((file) => !supported.includes(file)).forEach((file) => {
            errors.push(`${file.name}: format tidak didukung.`);
        });

        render();
        setMainStatus(errors.length ? errors.join(' ') : `${items.length} gambar siap dikonversi.`, errors.length ? 'warning' : 'info');
    };

    const convertAll = async () => {
        if (busy || items.length === 0) {
            return;
        }

        setBusy(true);
        setExport('', 'info');
        setProgress(1);

        try {
            for (let index = 0; index < items.length; index += 1) {
                await convertItem(items[index]);
                setProgress(((index + 1) / items.length) * 100);
                await new Promise((resolve) => window.setTimeout(resolve, 0));
            }

            const failed = items.filter((item) => item.status === 'error').length;
            setMainStatus(`Konversi selesai: ${doneItems().length} berhasil${failed ? `, ${failed} gagal` : ''}.`, failed ? 'warning' : 'success');
        } catch (error) {
            console.error(error);
            setMainStatus('Konversi gagal.', 'error');
        } finally {
            setBusy(false);
            setProgress(0);
        }
    };

    const downloadZip = async () => {
        const converted = doneItems();

        if (!converted.length || busy) {
            return;
        }

        setBusy(true);
        setExport('Menyiapkan ZIP...', 'info');

        try {
            const zip = new JSZip();
            const usedNames = new Set();

            converted.forEach((item) => {
                let name = outputName(item, item.resultFormat);
                let suffix = 1;

                while (usedNames.has(name)) {
                    const base = name.replace(/\.[^.]+$/, '');
                    const extension = name.split('.').pop();
                    name = `${base}-${suffix}.${extension}`;
                    suffix += 1;
                }

                usedNames.add(name);
                zip.file(name, item.resultBlob, { compression: 'STORE' });
            });

            const blob = await zip.generateAsync({ type: 'blob' });
            downloadBlob(blob, `image-converter-${new Date().toISOString().slice(0, 10)}.zip`);
            setExport(`ZIP berisi ${converted.length} gambar berhasil dibuat.`, 'success');
        } catch (error) {
            console.error(error);
            setExport('Gagal membuat ZIP.', 'error');
        } finally {
            setBusy(false);
        }
    };

    const clearAll = () => {
        if (busy) {
            return;
        }

        items.forEach(revokeResult);
        items.length = 0;
        render();
        setProgress(0);
        setMainStatus('', 'info');
        setExport('', 'info');
    };

    const updateResizeVisibility = () => {
        const mode = resizeMode.value;
        maxWrap.classList.toggle('hidden', mode !== 'max');
        percentWrap.classList.toggle('hidden', mode !== 'percent');
        exactWrap.classList.toggle('hidden', mode !== 'exact');
    };

    quality?.addEventListener('input', () => {
        qualityValue.textContent = `${quality.value}%`;
    });

    resizeMode.addEventListener('change', updateResizeVisibility);
    convertButton.addEventListener('click', convertAll);
    downloadAll.addEventListener('click', downloadZip);
    clearButton.addEventListener('click', clearAll);
    bindDropzone(dropzone, input, addFiles);

    updateResizeVisibility();
    render();
}
