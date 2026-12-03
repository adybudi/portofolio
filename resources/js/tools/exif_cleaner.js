import exifr from 'exifr';
import JSZip from 'jszip';
import { bindDropzone, downloadBlob, formatBytes, sanitizeFilename, setStatus } from './shared.js';

const MAX_FILES = 30;
const MAX_FILE_BYTES = 25 * 1024 * 1024;
const MAX_TOTAL_BYTES = 300 * 1024 * 1024;
const MAX_WORK_DIMENSION = 6000;
const MAX_WORK_PIXELS = 40_000_000;
const MAX_THUMB_SIZE = 160;
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

export function init() {
    const root = document.querySelector('[data-tool="exif-cleaner"]');

    if (!root) {
        return;
    }

    const $ = (selector) => root.querySelector(selector);

    const input = $('#exif-input');
    const dropzone = $('#exif-dropzone');
    const progress = $('#exif-progress');
    const progressBar = $('#exif-progress-bar');
    const progressText = $('#exif-progress-text');
    const summary = $('#exif-summary');
    const status = $('#exif-status');
    const qualitySelect = $('#exif-quality');
    const listCard = $('#exif-list-card');
    const list = $('#exif-list');
    const cleanAllButton = $('#exif-clean');
    const downloadAllButton = $('#exif-download-all');
    const clearButton = $('#exif-clear');
    const exportStatus = $('#exif-export-status');

    const state = {
        items: [],
        busy: false,
        zipping: false,
        sequence: 0,
    };

    const setStatusNode = (message, value = 'info') => setStatus(status, message, value);
    const setExportStatus = (message, value = 'info') => setStatus(exportStatus, message, value);

    const totalOriginalBytes = () => state.items.reduce((sum, item) => sum + item.originalSize, 0);
    const cleanedItems = () => state.items.filter((item) => item.cleaned && item.cleanBlob);

    const formatMime = (mime) => {
        if (mime === 'image/png') {
            return 'PNG';
        }

        if (mime === 'image/webp') {
            return 'WebP';
        }

        return 'JPG';
    };

    const formatDate = (value) => {
        if (!value) {
            return '';
        }

        const date = value instanceof Date ? value : new Date(value);

        if (Number.isNaN(date.getTime())) {
            return String(value);
        }

        return date.toLocaleString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    };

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

    const makeThumbnail = (source, width, height) => {
        const scale = Math.min(1, MAX_THUMB_SIZE / Math.max(width, height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(width * scale));
        canvas.height = Math.max(1, Math.round(height * scale));

        const context = canvas.getContext('2d');

        if (!context) {
            return '';
        }

        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';
        context.drawImage(source, 0, 0, canvas.width, canvas.height);

        const url = canvas.toDataURL('image/jpeg', 0.72);
        canvas.width = 0;
        canvas.height = 0;

        return url;
    };

    const readMetadata = async (file) => {
        const metadata = {
            make: '',
            model: '',
            date: null,
            software: '',
            copyright: '',
            orientation: null,
            gps: null,
            fieldCount: 0,
        };

        try {
            const data = await exifr.parse(file, [
                'Make',
                'Model',
                'DateTimeOriginal',
                'CreateDate',
                'ModifyDate',
                'Software',
                'Copyright',
                'Orientation',
            ]);

            if (data) {
                metadata.make = data.Make ? String(data.Make).trim() : '';
                metadata.model = data.Model ? String(data.Model).trim() : '';
                metadata.date = data.DateTimeOriginal || data.CreateDate || data.ModifyDate || null;
                metadata.software = data.Software ? String(data.Software).trim() : '';
                metadata.copyright = data.Copyright ? String(data.Copyright).trim() : '';
                metadata.orientation = data.Orientation ?? null;
            }
        } catch (error) {
            // Format tanpa EXIF (mis. WebP) atau metadata tidak terbaca.
        }

        try {
            const gps = await exifr.gps(file);

            if (gps && Number.isFinite(gps.latitude) && Number.isFinite(gps.longitude)) {
                metadata.gps = { lat: gps.latitude, lon: gps.longitude };
            }
        } catch (error) {
            // No GPS or not readable.
        }

        metadata.fieldCount = [
            metadata.make || metadata.model,
            metadata.date,
            metadata.gps,
            metadata.software,
            metadata.copyright,
            metadata.orientation,
        ].filter(Boolean).length;

        return metadata;
    };

    const updateUiState = () => {
        const count = state.items.length;
        const cleanedCount = cleanedItems().length;

        if (summary) {
            summary.textContent = count
                ? `${count} foto · ${formatBytes(totalOriginalBytes())} · ${cleanedCount} bersih`
                : 'Belum ada foto.';
        }

        listCard?.classList.toggle('hidden', count === 0);

        if (cleanAllButton) {
            cleanAllButton.disabled = state.busy || state.zipping || count === 0;
        }

        if (downloadAllButton) {
            downloadAllButton.disabled = state.busy || state.zipping || cleanedCount === 0;
        }

        if (clearButton) {
            clearButton.disabled = state.busy || state.zipping;
        }

        if (qualitySelect) {
            qualitySelect.disabled = state.busy || state.zipping;
        }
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

    const addMetaRow = (container, label, value) => {
        if (!value) {
            return;
        }

        const row = document.createElement('div');
        row.className = 'flex items-start justify-between gap-3 border-b border-slate-100 py-1 last:border-0 dark:border-slate-800';

        const key = document.createElement('span');
        key.className = 'shrink-0 text-[9px] font-bold uppercase tracking-wider text-subtext';
        key.textContent = label;

        const text = document.createElement('span');
        text.className = 'text-right text-[10px] text-heading break-words';
        text.textContent = value;

        row.append(key, text);
        container.appendChild(row);
    };

    const cleanFileName = (item) => {
        const base = sanitizeFilename(item.name.replace(/\.[^.]+$/, ''), 'foto');
        const ext = item.cleanMime === 'image/png' ? 'png' : 'jpg';

        return `${base}-clean.${ext}`;
    };

    const renderItem = (item) => {
        const card = document.createElement('li');
        card.className = 'border border-slate-200 dark:border-slate-800 bg-white dark:bg-[#131924] p-3 sm:p-4 space-y-3';

        const top = document.createElement('div');
        top.className = 'flex items-start gap-3';

        const thumb = document.createElement('img');
        thumb.src = item.thumbUrl;
        thumb.alt = `Thumbnail ${item.name}`;
        thumb.className = 'h-20 w-20 shrink-0 border border-slate-200 bg-white object-contain dark:border-slate-800';

        const info = document.createElement('div');
        info.className = 'min-w-0 flex-1 space-y-1';

        const titleRow = document.createElement('div');
        titleRow.className = 'flex flex-wrap items-center gap-2';

        const name = document.createElement('p');
        name.className = 'truncate text-sm font-semibold text-heading';
        name.textContent = item.name;

        titleRow.appendChild(name);

        if (item.metadata.gps) {
            const gpsBadge = document.createElement('span');
            gpsBadge.className = 'border border-amber-300 bg-amber-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-amber-700 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-300';
            gpsBadge.textContent = 'GPS terdeteksi';
            titleRow.appendChild(gpsBadge);
        }

        if (item.cleaned) {
            const cleanBadge = document.createElement('span');
            cleanBadge.className = 'border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-emerald-700 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300';
            cleanBadge.textContent = 'Bersih';
            titleRow.appendChild(cleanBadge);
        }

        const meta = document.createElement('p');
        meta.className = 'text-[10px] font-mono text-subtext';
        meta.textContent = `${formatMime(item.mime)} · ${item.width} × ${item.height} · ${formatBytes(item.originalSize)}`;

        info.append(titleRow, meta);
        top.append(thumb, info);

        const metaBox = document.createElement('div');
        metaBox.className = 'border border-slate-200 bg-slate-50 p-2 dark:border-slate-800 dark:bg-[#0b0f17]';

        if (item.metadata.fieldCount === 0) {
            const empty = document.createElement('p');
            empty.className = 'text-[10px] text-subtext';
            empty.textContent = 'Tidak ada metadata EXIF yang terdeteksi.';
            metaBox.appendChild(empty);
        } else {
            addMetaRow(metaBox, 'Kamera', [item.metadata.make, item.metadata.model].filter(Boolean).join(' '));
            addMetaRow(metaBox, 'Tanggal', formatDate(item.metadata.date));
            addMetaRow(
                metaBox,
                'GPS',
                item.metadata.gps
                    ? `${item.metadata.gps.lat.toFixed(6)}, ${item.metadata.gps.lon.toFixed(6)}`
                    : ''
            );
            addMetaRow(metaBox, 'Software', item.metadata.software);
            addMetaRow(metaBox, 'Copyright', item.metadata.copyright);
            addMetaRow(metaBox, 'Orientasi', item.metadata.orientation ? String(item.metadata.orientation) : '');
        }

        const bottom = document.createElement('div');
        bottom.className = 'flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3 dark:border-slate-800';

        const stateText = document.createElement('p');
        stateText.className = 'text-[10px] font-mono uppercase tracking-wider text-subtext';
        stateText.textContent = item.cleaned
            ? `Bersih · ${formatBytes(item.cleanSize)}`
            : 'Belum dibersihkan';

        const actions = document.createElement('div');
        actions.className = 'flex flex-wrap items-center gap-1';

        const buttonClass = 'border border-slate-300 dark:border-slate-700 px-2.5 py-2 text-[9px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40';

        const cleanButton = document.createElement('button');
        cleanButton.type = 'button';
        cleanButton.className = buttonClass;
        cleanButton.textContent = 'Bersihkan';
        cleanButton.disabled = state.busy;
        cleanButton.addEventListener('click', () => cleanOne(item.id));

        const downloadButton = document.createElement('button');
        downloadButton.type = 'button';
        downloadButton.className = 'border border-[#10b981] px-2.5 py-2 text-[9px] font-extrabold uppercase tracking-widest text-[#10b981] transition-colors hover:bg-[#10b981] hover:text-white disabled:cursor-not-allowed disabled:opacity-40';
        downloadButton.textContent = 'Unduh';
        downloadButton.disabled = state.busy || !item.cleaned;
        downloadButton.addEventListener('click', () => downloadItem(item));

        const deleteButton = document.createElement('button');
        deleteButton.type = 'button';
        deleteButton.className = 'border border-rose-300 px-2.5 py-2 text-[9px] font-extrabold uppercase tracking-widest text-rose-600 transition-colors hover:bg-rose-500 hover:text-white disabled:cursor-not-allowed disabled:opacity-40 dark:border-rose-700 dark:text-rose-400';
        deleteButton.textContent = 'Hapus';
        deleteButton.disabled = state.busy;
        deleteButton.addEventListener('click', () => deleteItem(item.id));

        actions.append(cleanButton, downloadButton, deleteButton);
        bottom.append(stateText, actions);
        card.append(top, metaBox, bottom);

        return card;
    };

    const renderList = () => {
        if (!list) {
            return;
        }

        list.replaceChildren();
        state.items.forEach((item) => list.appendChild(renderItem(item)));
        updateUiState();
    };

    const handleFiles = async (fileList) => {
        if (state.busy || state.zipping) {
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
                skipped.push(`${file.name} (maks ${MAX_FILES} foto)`);
                return;
            }

            if (!ACCEPTED_TYPES.includes(file.type)) {
                const heic = /\.(heic|heif)$/i.test(file.name) || ['image/heic', 'image/heif'].includes(file.type);
                skipped.push(`${file.name} (${heic ? 'HEIC, gunakan tool HEIC to JPG' : 'format'})`);
                return;
            }

            if (file.size > MAX_FILE_BYTES) {
                skipped.push(`${file.name} (lebih dari 25 MB)`);
                return;
            }

            if (runningTotal + file.size > MAX_TOTAL_BYTES) {
                skipped.push(`${file.name} (total melebihi 300 MB)`);
                return;
            }

            runningTotal += file.size;
            accepted.push(file);
        });

        if (!accepted.length) {
            setStatusNode(skipped.length ? `Tidak ada foto yang bisa diproses. ${skipped.slice(0, 3).join(', ')}` : 'Pilih foto terlebih dahulu.', 'error');
            return;
        }

        setBusy(true);
        progress?.classList.remove('hidden');
        setProgress(0, accepted.length);
        setStatusNode(`Membaca ${accepted.length} foto...`, 'info');

        const errors = [];

        try {
            for (let index = 0; index < accepted.length; index += 1) {
                const file = accepted[index];

                setStatusNode(`Membaca metadata ${index + 1} dari ${accepted.length}: ${file.name}`, 'info');

                try {
                    const metadata = await readMetadata(file);
                    const decoded = await decodeFile(file);
                    let item;

                    try {
                        const thumbUrl = makeThumbnail(decoded.source, decoded.width, decoded.height);
                        state.sequence += 1;
                        item = {
                            id: `exif-${Date.now()}-${state.sequence}`,
                            file,
                            name: file.name,
                            originalSize: file.size,
                            mime: file.type,
                            width: decoded.width,
                            height: decoded.height,
                            thumbUrl,
                            metadata,
                            cleanBlob: null,
                            cleanSize: 0,
                            cleanMime: '',
                            cleaned: false,
                        };
                    } finally {
                        decoded.cleanup?.();
                    }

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
            progress?.classList.add('hidden');
        }

        if (!state.items.length) {
            setStatusNode(errors[0] || 'Tidak ada foto yang berhasil diproses.', 'error');
            return;
        }

        const messages = [`${state.items.length} foto siap.`];

        if (skipped.length) {
            messages.push(`${skipped.length} file dilewati.`);
        }

        if (errors.length) {
            messages.push(`${errors.length} foto gagal.`);
        }

        setStatusNode(messages.join(' '), skipped.length || errors.length ? 'warning' : 'success');
    };

    const cleanItem = async (item) => {
        const decoded = await decodeFile(item.file);

        try {
            let width = decoded.width;
            let height = decoded.height;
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

            const outputMime = item.mime === 'image/png' ? 'image/png' : 'image/jpeg';

            if (outputMime !== 'image/png') {
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, canvas.width, canvas.height);
            }

            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';
            context.drawImage(decoded.source, 0, 0, canvas.width, canvas.height);

            const quality = outputMime === 'image/png'
                ? undefined
                : Math.min(1, Math.max(0.5, Number(qualitySelect?.value) || 0.92));
            const blob = await canvasToBlob(canvas, outputMime, quality);

            item.cleanBlob = blob;
            item.cleanSize = blob.size;
            item.cleanMime = outputMime;
            item.cleanWidth = canvas.width;
            item.cleanHeight = canvas.height;
            item.cleaned = true;

            canvas.width = 0;
            canvas.height = 0;
        } finally {
            decoded.cleanup?.();
        }
    };

    const cleanOne = async (id) => {
        const item = state.items.find((entry) => entry.id === id);

        if (!item || state.busy) {
            return;
        }

        setBusy(true);
        setStatusNode(`Membersihkan ${item.name}...`, 'info');

        try {
            await cleanItem(item);
            renderList();
            setStatusNode(`${item.name} berhasil dibersihkan.`, 'success');
        } catch (error) {
            console.error(error);
            setStatusNode(error.message || 'Gagal membersihkan foto.', 'error');
            renderList();
        } finally {
            setBusy(false);
        }
    };

    const cleanAll = async () => {
        if (state.busy || !state.items.length) {
            return;
        }

        setBusy(true);
        progress?.classList.remove('hidden');
        setProgress(0, state.items.length);
        setStatusNode('Membersihkan metadata...', 'info');
        const errors = [];

        try {
            for (let index = 0; index < state.items.length; index += 1) {
                const item = state.items[index];

                try {
                    await cleanItem(item);
                } catch (error) {
                    console.error(error);
                    errors.push(`${item.name}: ${error.message || 'gagal'}`);
                }

                renderList();
                setProgress(index + 1, state.items.length);
                await new Promise((resolve) => window.setTimeout(resolve, 0));
            }
        } finally {
            setBusy(false);
            progress?.classList.add('hidden');
        }

        const cleanedCount = cleanedItems().length;

        setStatusNode(
            `Selesai. ${cleanedCount} dari ${state.items.length} foto sudah dibersihkan.${errors.length ? ` ${errors.length} gagal.` : ''}`,
            errors.length ? 'warning' : 'success'
        );
    };

    const downloadItem = (item) => {
        if (!item.cleanBlob) {
            return;
        }

        downloadBlob(item.cleanBlob, cleanFileName(item));
        setExportStatus(`${cleanFileName(item)} diunduh.`, 'success');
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
        setStatusNode('Foto dihapus.', 'warning');
    };

    const downloadZip = async () => {
        const items = cleanedItems();

        if (state.busy || state.zipping || !items.length) {
            return;
        }

        state.zipping = true;
        updateUiState();
        setExportStatus('Membuat ZIP...', 'info');

        try {
            const zip = new JSZip();

            items.forEach((item) => {
                zip.file(cleanFileName(item), item.cleanBlob);
            });

            const blob = await zip.generateAsync({ type: 'blob', compression: 'STORE' });
            const now = new Date();
            const pad = (value) => String(value).padStart(2, '0');
            const stamp = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}-${pad(now.getHours())}${pad(now.getMinutes())}`;

            downloadBlob(blob, `exif-clean-${stamp}.zip`);
            setExportStatus(
                `ZIP siap (${formatBytes(blob.size)}) · ${items.length} foto.${items.length < state.items.length ? ` ${state.items.length - items.length} foto belum dibersihkan.` : ''}`,
                items.length < state.items.length ? 'warning' : 'success'
            );
        } catch (error) {
            console.error(error);
            setExportStatus(error.message || 'Gagal membuat ZIP.', 'error');
        } finally {
            state.zipping = false;
            updateUiState();
        }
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
        progress?.classList.add('hidden');
    };

    bindDropzone(dropzone, input, handleFiles);

    cleanAllButton?.addEventListener('click', cleanAll);
    downloadAllButton?.addEventListener('click', downloadZip);
    clearButton?.addEventListener('click', resetAll);

    renderList();
}
