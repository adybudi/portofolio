import JSZip from 'jszip';
import { bindDropzone, createButton, downloadBlob, formatBytes, sanitizeFilename, setStatus } from './shared.js';

const MAX_FILES = 20;
const MAX_FILE_BYTES = 20 * 1024 * 1024;
const MAX_TOTAL_BYTES = 200 * 1024 * 1024;
const MAX_DIMENSION_LIMIT = 10000;

const FORMATS = {
    jpeg: { mime: 'image/jpeg', extension: 'jpg', label: 'JPG' },
    png: { mime: 'image/png', extension: 'png', label: 'PNG' },
    webp: { mime: 'image/webp', extension: 'webp', label: 'WebP' },
};

export function init() {
    const root = document.querySelector('[data-tool="heic-to-jpg"]');

    if (!root) {
        return;
    }

    const input = root.querySelector('#heic-input');
    const dropzone = root.querySelector('#heic-dropzone');
    const format = root.querySelector('#heic-format');
    const quality = root.querySelector('#heic-quality');
    const qualityValue = root.querySelector('#heic-quality-value');
    const maxDimension = root.querySelector('#heic-max-dimension');
    const convertButton = root.querySelector('#heic-convert');
    const downloadAll = root.querySelector('#heic-download-all');
    const clearButton = root.querySelector('#heic-clear');
    const list = root.querySelector('#heic-list');
    const empty = root.querySelector('#heic-empty');
    const status = root.querySelector('#heic-status');
    const exportStatus = root.querySelector('#heic-export-status');
    const summary = root.querySelector('#heic-summary');
    const progressWrap = root.querySelector('#heic-progress-wrap');
    const progressBar = root.querySelector('#heic-progress-bar');

    const items = [];
    let busy = false;
    let heicModule = null;

    const setMainStatus = (message, value = 'info') => setStatus(status, message, value);
    const setExport = (message, value = 'info') => setStatus(exportStatus, message, value);

    const isHeic = (file) => /\.(heic|heif)$/i.test(file.name)
        || ['image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence'].includes(file.type);

    const formatConfig = () => FORMATS[format?.value] || FORMATS.jpeg;

    const outputName = (item, selectedFormat = formatConfig()) => {
        const base = sanitizeFilename(item.name.replace(/\.(heic|heif)$/i, ''), 'foto');
        return `${base}.${selectedFormat.extension}`;
    };

    const setProgress = (value) => {
        const percent = Math.max(0, Math.min(100, Math.round(value)));
        progressWrap.classList.toggle('hidden', percent === 0);
        progressBar.style.width = `${percent}%`;
        progressWrap.setAttribute('aria-valuenow', String(percent));
    };

    const revokeResult = (item) => {
        if (item.resultUrl) {
            URL.revokeObjectURL(item.resultUrl);
            item.resultUrl = null;
        }
    };

    const totalSize = () => items.reduce((sum, item) => sum + item.size, 0);
    const doneItems = () => items.filter((item) => item.status === 'done' && item.resultBlob);

    const setBusy = (value) => {
        busy = value;

        convertButton.disabled = value || items.length === 0;
        clearButton.disabled = value || items.length === 0;
        downloadAll.disabled = value || doneItems().length === 0;
        convertButton.textContent = value ? 'Mengonversi...' : 'Konversi semua';

        render();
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
                thumb.className = 'heic-thumb';
                thumb.src = item.resultUrl;
                thumb.alt = `Preview ${item.name}`;
                thumbWrap.appendChild(thumb);
            } else {
                const icon = document.createElement('span');
                icon.className = 'text-xs font-bold uppercase text-subtext';
                icon.textContent = 'HEIC';
                thumbWrap.appendChild(icon);
            }

            const info = document.createElement('div');
            info.className = 'min-w-0 flex-1';

            const name = document.createElement('p');
            name.className = 'truncate text-sm font-semibold text-heading';
            name.textContent = item.name;

            const meta = document.createElement('p');
            meta.className = 'mt-0.5 text-[11px] font-mono text-subtext';

            if (item.status === 'done') {
                meta.textContent = `${formatBytes(item.size)} → ${formatBytes(item.resultSize)} · ${item.width}×${item.height}`;
            } else if (item.status === 'converting') {
                meta.textContent = `${formatBytes(item.size)} · mengonversi...`;
            } else if (item.status === 'error') {
                meta.textContent = item.error || 'Gagal mengonversi.';
            } else {
                meta.textContent = `${formatBytes(item.size)} · menunggu`;
            }

            info.append(name, meta);

            const actions = document.createElement('div');
            actions.className = 'flex shrink-0 items-center gap-1';

            if (item.status === 'done' && item.resultBlob) {
                const download = createButton('↓', `Unduh ${outputName(item)}`, 'h-8 w-8 border border-slate-200 text-xs font-bold text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] dark:border-slate-700');
                download.disabled = busy;
                download.addEventListener('click', () => {
                    downloadBlob(item.resultBlob, outputName(item, item.resultFormat));
                });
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
            summary.textContent = items.length
                ? `${items.length} file · ${formatBytes(totalSize())}`
                : 'Belum ada file.';
        }

        convertButton.disabled = busy || items.length === 0;
        clearButton.disabled = busy || items.length === 0;
        downloadAll.disabled = busy || doneItems().length === 0;
    };

    const decodeHeic = async (file) => {
        try {
            const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
            return bitmap;
        } catch (error) {
            if (!heicModule) {
                heicModule = import('heic-to');
            }

            const { heicTo } = await heicModule;
            const bitmap = await heicTo({
                blob: file,
                type: 'bitmap',
                options: { imageOrientation: 'from-image' },
            });

            return bitmap;
        }
    };

    const convertItem = async (item) => {
        item.status = 'converting';
        item.error = '';
        render();

        const selectedFormat = formatConfig();
        const max = Math.min(MAX_DIMENSION_LIMIT, Math.max(0, Math.floor(Number(maxDimension?.value) || 0)));
        let bitmap = null;

        try {
            bitmap = await decodeHeic(item.file);
            const width = bitmap.width;
            const height = bitmap.height;
            const scale = max > 0 ? Math.min(1, max / Math.max(width, height)) : 1;
            const outputWidth = Math.max(1, Math.round(width * scale));
            const outputHeight = Math.max(1, Math.round(height * scale));
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');

            canvas.width = outputWidth;
            canvas.height = outputHeight;

            if (selectedFormat.mime === 'image/jpeg') {
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, outputWidth, outputHeight);
            }

            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';
            context.drawImage(bitmap, 0, 0, outputWidth, outputHeight);
            bitmap.close?.();
            bitmap = null;

            const qualityValueNumber = Math.min(95, Math.max(70, Number(quality?.value) || 85)) / 100;
            let resultFormat = selectedFormat;
            let blob = await new Promise((resolve) => canvas.toBlob(resolve, selectedFormat.mime, qualityValueNumber));

            if (!blob && selectedFormat.mime === 'image/webp') {
                resultFormat = FORMATS.jpeg;
                blob = await new Promise((resolve) => canvas.toBlob(resolve, resultFormat.mime, qualityValueNumber));
                item.notice = 'WebP tidak didukung browser; hasil memakai JPG.';
            }

            if (!blob) {
                throw new Error('Gagal membuat file hasil.');
            }

            revokeResult(item);
            item.resultBlob = blob;
            item.resultSize = blob.size;
            item.resultFormat = resultFormat;
            item.resultUrl = URL.createObjectURL(blob);
            item.width = outputWidth;
            item.height = outputHeight;
            item.status = 'done';

            canvas.width = 0;
            canvas.height = 0;
        } catch (error) {
            console.error(error);
            bitmap?.close?.();
            item.status = 'error';
            item.error = error?.message || 'File HEIC tidak valid atau tidak didukung.';
        }

        render();
    };

    const addFiles = async (fileList) => {
        if (busy) {
            return;
        }

        const files = Array.from(fileList);

        if (!files.length) {
            return;
        }

        const incoming = files.filter((file) => isHeic(file) && file.size > 0);
        const incomingTotal = incoming.reduce((sum, file) => sum + file.size, 0);

        if (incomingTotal > MAX_TOTAL_BYTES) {
            setMainStatus(`Total file melebihi ${formatBytes(MAX_TOTAL_BYTES)}.`, 'error');
            return;
        }

        const errors = [];

        for (const file of incoming) {
            if (items.length >= MAX_FILES) {
                errors.push(`Maksimal ${MAX_FILES} file per sesi.`);
                break;
            }

            if (file.size > MAX_FILE_BYTES) {
                errors.push(`${file.name}: melebihi ${formatBytes(MAX_FILE_BYTES)}.`);
                continue;
            }

            items.push({
                id: `heic-${Date.now()}-${items.length}`,
                file,
                name: file.name,
                size: file.size,
                status: 'pending',
                resultBlob: null,
                resultUrl: null,
                resultSize: 0,
                resultFormat: null,
                width: 0,
                height: 0,
                error: '',
                notice: '',
            });
        }

        files.filter((file) => !isHeic(file)).forEach((file) => {
            errors.push(`${file.name}: bukan file HEIC/HEIF.`);
        });

        render();
        setMainStatus(errors.length ? errors.join(' ') : `${items.length} file siap dikonversi.`, errors.length ? 'warning' : 'info');
    };

    const convertAll = async () => {
        if (busy || items.length === 0) {
            return;
        }

        setBusy(true);
        setProgress(1);
        setExport('', 'info');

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

            converted.forEach((item, index) => {
                const name = outputName(item, item.resultFormat);
                zip.file(name, item.resultBlob);
            });

            const blob = await zip.generateAsync({ type: 'blob' });
            downloadBlob(blob, `heic-to-jpg-${new Date().toISOString().slice(0, 10)}.zip`);
            setExport(`ZIP berisi ${converted.length} file berhasil dibuat.`, 'success');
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

    quality?.addEventListener('input', () => {
        if (qualityValue) {
            qualityValue.textContent = `${quality.value}%`;
        }
    });

    convertButton.addEventListener('click', convertAll);
    downloadAll.addEventListener('click', downloadZip);
    clearButton.addEventListener('click', clearAll);

    bindDropzone(dropzone, input, addFiles);
}
