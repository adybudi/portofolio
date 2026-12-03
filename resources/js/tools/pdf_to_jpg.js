import JSZip from 'jszip';
import { getDocument, GlobalWorkerOptions } from 'pdfjs-dist';
import pdfWorkerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
import { bindDropzone, downloadBlob, formatBytes, sanitizeFilename, setStatus } from './shared.js';

GlobalWorkerOptions.workerSrc = pdfWorkerUrl;

const MAX_FILE_BYTES = 100 * 1024 * 1024;
const MAX_PAGES = 500;
const MAX_OUTPUT_PIXELS = 40_000_000;
const MAX_TOTAL_OUTPUT_BYTES = 300 * 1024 * 1024;
const THUMB_WIDTH = 180;

const FORMATS = {
    jpg: { mime: 'image/jpeg', ext: 'jpg', label: 'JPG' },
    png: { mime: 'image/png', ext: 'png', label: 'PNG' },
};

export function init() {
    const root = document.querySelector('[data-tool="pdf-to-jpg"]');

    if (!root) {
        return;
    }

    const input = root.querySelector('#p2j-input');
    const dropzone = root.querySelector('#p2j-dropzone');
    const status = root.querySelector('#p2j-status');
    const summary = root.querySelector('#p2j-summary');
    const settings = root.querySelector('#p2j-settings');
    const formatSelect = root.querySelector('#p2j-format');
    const dpiSelect = root.querySelector('#p2j-dpi');
    const qualitySelect = root.querySelector('#p2j-quality');
    const rangeInput = root.querySelector('#p2j-range');
    const convertButton = root.querySelector('#p2j-convert');
    const clearButton = root.querySelector('#p2j-clear');
    const progress = root.querySelector('#p2j-progress');
    const progressWrap = root.querySelector('#p2j-progress-wrap');
    const progressBar = root.querySelector('#p2j-progress-bar');
    const progressText = root.querySelector('#p2j-progress-text');
    const result = root.querySelector('#p2j-result');
    const resultSummary = root.querySelector('#p2j-result-summary');
    const list = root.querySelector('#p2j-list');
    const downloadAll = root.querySelector('#p2j-download-all');
    const exportStatus = root.querySelector('#p2j-export-status');

    const state = {
        file: null,
        pdf: null,
        pageCount: 0,
        results: [],
        busy: false,
        zipping: false,
        loadToken: 0,
    };

    const setP2jStatus = (message, value = 'info') => setStatus(status, message, value);
    const setExportStatus = (message, value = 'info') => setStatus(exportStatus, message, value);

    const currentFormat = () => FORMATS[formatSelect?.value] || FORMATS.jpg;
    const currentDpi = () => Math.max(72, Number(dpiSelect?.value) || 150);
    const currentQuality = () => {
        const value = Number(qualitySelect?.value);

        return Number.isFinite(value) ? Math.min(1, Math.max(0.1, value)) : 0.9;
    };

    const updateFormatUI = () => {
        const isPng = currentFormat().mime === 'image/png';

        if (qualitySelect) {
            qualitySelect.disabled = isPng || state.busy;
        }
    };

    const updateActions = () => {
        const hasPdf = Boolean(state.pdf);
        const hasResults = state.results.length > 0;

        if (convertButton) {
            convertButton.disabled = state.busy || !hasPdf;
        }

        if (clearButton) {
            clearButton.disabled = state.busy || state.zipping;
        }

        if (downloadAll) {
            downloadAll.disabled = state.busy || state.zipping || !hasResults;
        }

        [formatSelect, dpiSelect, rangeInput].forEach((element) => {
            if (element) {
                element.disabled = state.busy;
            }
        });

        updateFormatUI();
    };

    const setBusy = (busy) => {
        state.busy = busy;
        updateActions();
    };

    const setProgress = (value, label) => {
        const percent = Math.round(Math.min(1, Math.max(0, value)) * 100);

        if (progressBar) {
            progressBar.style.width = `${percent}%`;
        }

        if (progressText) {
            progressText.textContent = label || `${percent}%`;
        }

        progressWrap?.setAttribute('aria-valuenow', String(percent));
    };

    const canvasToBlob = (canvas, type, quality) => new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (blob) {
                resolve(blob);
                return;
            }

            reject(new Error('Gagal membuat gambar.'));
        }, type, quality);
    });

    const destroyPdf = () => {
        if (state.pdf) {
            state.pdf.destroy().catch(() => {});
            state.pdf = null;
        }

        state.pageCount = 0;
    };

    const revokeResults = () => {
        if (list) {
            list.replaceChildren();
        }

        state.results = [];
    };

    const resetAll = () => {
        state.loadToken += 1;
        destroyPdf();
        revokeResults();
        state.file = null;

        if (input) {
            input.value = '';
        }

        if (summary) {
            summary.textContent = 'Belum ada PDF.';
        }

        settings?.classList.add('hidden');
        progress?.classList.add('hidden');
        result?.classList.add('hidden');

        if (rangeInput) {
            rangeInput.value = '';
        }

        setProgress(0);
        setP2jStatus('', 'info');
        setExportStatus('', 'info');
        updateActions();
    };

    const parseRange = (value, pageCount) => {
        const raw = String(value || '').trim();

        if (!raw) {
            return Array.from({ length: pageCount }, (_, index) => index + 1);
        }

        const pages = new Set();

        for (const part of raw.split(',')) {
            const token = part.trim();

            if (!token) {
                continue;
            }

            const match = /^(\d+)(?:\s*-\s*(\d+))?$/.exec(token);

            if (!match) {
                throw new Error('Format range tidak valid. Contoh: 1-3,5');
            }

            const start = Number(match[1]);
            const end = match[2] ? Number(match[2]) : start;

            if (start < 1 || end < 1 || start > pageCount || end > pageCount || start > end) {
                throw new Error(`Range ${token} di luar halaman 1-${pageCount}.`);
            }

            for (let page = start; page <= end; page += 1) {
                pages.add(page);
            }
        }

        const sorted = [...pages].sort((a, b) => a - b);

        if (!sorted.length) {
            throw new Error('Range halaman kosong. Contoh: 1-3,5');
        }

        return sorted;
    };

    const makeThumbnail = (canvas) => {
        const scale = Math.min(1, THUMB_WIDTH / canvas.width);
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

    const renderPage = async (pageNumber, dpi, format, quality) => {
        const page = await state.pdf.getPage(pageNumber);
        let viewport = page.getViewport({ scale: dpi / 72 });
        let capped = false;

        if (viewport.width * viewport.height > MAX_OUTPUT_PIXELS) {
            const factor = Math.sqrt(MAX_OUTPUT_PIXELS / (viewport.width * viewport.height));
            viewport = page.getViewport({ scale: (dpi / 72) * factor });
            capped = true;
        }

        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.ceil(viewport.width));
        canvas.height = Math.max(1, Math.ceil(viewport.height));

        const context = canvas.getContext('2d');

        if (!context) {
            throw new Error('Canvas tidak tersedia di browser ini.');
        }

        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);

        try {
            await page.render({ canvasContext: context, viewport }).promise;
        } finally {
            page.cleanup();
        }

        const blob = await canvasToBlob(canvas, format.mime, format.mime === 'image/png' ? undefined : quality);
        const width = canvas.width;
        const height = canvas.height;
        const thumbUrl = makeThumbnail(canvas);

        canvas.width = 0;
        canvas.height = 0;

        return {
            pageNumber,
            blob,
            width,
            height,
            size: blob.size,
            thumbUrl,
            ext: format.ext,
            mime: format.mime,
            capped,
        };
    };

    const baseName = () => sanitizeFilename(
        (state.file?.name || 'dokumen').replace(/\.pdf$/i, ''),
        'dokumen'
    );

    const itemFileName = (item) => {
        const pad = String(item.pageNumber).padStart(3, '0');

        return `${baseName()}-halaman-${pad}.${item.ext}`;
    };

    const renderResultItem = (item) => {
        if (!list) {
            return;
        }

        const card = document.createElement('div');
        card.className = 'border border-slate-200 dark:border-slate-800 bg-white dark:bg-[#131924] p-2 space-y-2';

        const image = document.createElement('img');
        image.src = item.thumbUrl;
        image.alt = `Halaman ${item.pageNumber}`;
        image.className = 'h-32 w-full object-contain bg-white';
        image.loading = 'lazy';

        const meta = document.createElement('div');
        meta.className = 'space-y-1';

        const title = document.createElement('p');
        title.className = 'text-[11px] font-bold text-heading';
        title.textContent = `Halaman ${item.pageNumber}`;

        const detail = document.createElement('p');
        detail.className = 'text-[10px] font-mono text-subtext';
        detail.textContent = `${item.width} × ${item.height} · ${formatBytes(item.size)}${item.capped ? ' · di-cap' : ''}`;

        const download = document.createElement('button');
        download.type = 'button';
        download.className = 'w-full border border-[#0096c7] px-2 py-2 text-[9px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white';
        download.textContent = `Unduh ${item.ext.toUpperCase()}`;
        download.addEventListener('click', () => downloadBlob(item.blob, itemFileName(item)));

        meta.append(title, detail);
        card.append(image, meta, download);
        list.appendChild(card);
    };

    const handleFile = async (file) => {
        if (!file || state.busy || state.zipping) {
            return;
        }

        if (!/\.pdf$/i.test(file.name) && file.type !== 'application/pdf') {
            setP2jStatus('File harus berformat PDF.', 'error');
            return;
        }

        if (file.size > MAX_FILE_BYTES) {
            setP2jStatus('Ukuran PDF maksimal 100 MB.', 'error');
            return;
        }

        resetAll();

        const token = ++state.loadToken;
        setP2jStatus('Memuat PDF...', 'info');

        try {
            const bytes = await file.arrayBuffer();
            const header = new TextDecoder().decode(bytes.slice(0, 1024));

            if (!header.includes('%PDF-')) {
                throw new Error('File bukan PDF yang valid.');
            }

            const pdf = await getDocument({ data: bytes.slice(0) }).promise;

            if (token !== state.loadToken) {
                await pdf.destroy();
                return;
            }

            if (pdf.numPages > MAX_PAGES) {
                await pdf.destroy();
                throw new Error(`PDF maksimal ${MAX_PAGES} halaman.`);
            }

            state.pdf = pdf;
            state.file = file;
            state.pageCount = pdf.numPages;

            if (summary) {
                summary.textContent = `${file.name} · ${pdf.numPages} halaman · ${formatBytes(file.size)}`;
            }

            settings?.classList.remove('hidden');
            result?.classList.add('hidden');
            progress?.classList.add('hidden');
            setP2jStatus('PDF siap dikonversi.', 'success');
            updateActions();
        } catch (error) {
            console.error(error);
            const message = error?.name === 'PasswordException' || /password/i.test(error?.message || '')
                ? 'PDF terenkripsi belum didukung. Hapus password terlebih dahulu.'
                : (error.message || 'Gagal memuat PDF.');

            setP2jStatus(message, 'error');

            if (summary) {
                summary.textContent = 'Belum ada PDF.';
            }

            settings?.classList.add('hidden');
            updateActions();
        }
    };

    const convert = async () => {
        if (state.busy || !state.pdf) {
            return;
        }

        let pages;

        try {
            pages = parseRange(rangeInput?.value, state.pageCount);
        } catch (error) {
            setP2jStatus(error.message, 'error');
            return;
        }

        const format = currentFormat();
        const dpi = currentDpi();
        const quality = currentQuality();

        revokeResults();
        setBusy(true);
        result?.classList.add('hidden');
        progress?.classList.remove('hidden');
        setProgress(0, `0 / ${pages.length}`);
        setExportStatus('', 'info');
        setP2jStatus(`Mengonversi ${pages.length} halaman...`, 'info');

        const results = [];
        const errors = [];
        let totalBytes = 0;
        let cappedCount = 0;
        let stopped = false;

        try {
            for (let index = 0; index < pages.length; index += 1) {
                const pageNumber = pages[index];

                try {
                    const item = await renderPage(pageNumber, dpi, format, quality);

                    results.push(item);
                    totalBytes += item.size;

                    if (item.capped) {
                        cappedCount += 1;
                    }

                    renderResultItem(item);
                } catch (error) {
                    console.error(error);
                    errors.push(`Halaman ${pageNumber}: ${error.message || 'gagal'}`);
                }

                setProgress((index + 1) / pages.length, `${index + 1} / ${pages.length}`);

                if (totalBytes > MAX_TOTAL_OUTPUT_BYTES) {
                    stopped = true;
                    break;
                }

                await new Promise((resolve) => window.setTimeout(resolve, 0));
            }

            state.results = results;

            if (!results.length) {
                setP2jStatus('Tidak ada halaman yang berhasil dikonversi.', 'error');
                result?.classList.add('hidden');
                return;
            }

            result?.classList.remove('hidden');

            if (resultSummary) {
                resultSummary.textContent = `${results.length} gambar · ${formatBytes(totalBytes)} · ${format.label} ${dpi} DPI`;
            }

            const notes = [];

            if (errors.length) {
                notes.push(`${errors.length} halaman gagal.`);
            }

            if (cappedCount) {
                notes.push(`${cappedCount} halaman diturunkan resolusinya karena batas 40 MP.`);
            }

            if (stopped) {
                notes.push('Batas ukuran hasil tercapai; sebagian halaman tidak diproses.');
            }

            setP2jStatus(
                `Konversi selesai. ${results.length} gambar siap diunduh.${notes.length ? ' ' + notes.join(' ') : ''}`,
                errors.length || stopped || cappedCount ? 'warning' : 'success'
            );
            updateActions();
        } catch (error) {
            console.error(error);
            setP2jStatus(error.message || 'Gagal mengonversi PDF.', 'error');
        } finally {
            setBusy(false);
            progress?.classList.add('hidden');
            updateActions();
        }
    };

    const downloadZip = async () => {
        if (state.busy || state.zipping || !state.results.length) {
            return;
        }

        state.zipping = true;
        updateActions();
        setExportStatus('Membuat ZIP...', 'info');

        const zipBase = baseName();

        try {
            const zip = new JSZip();

            state.results.forEach((item) => {
                zip.file(itemFileName(item), item.blob);
            });

            const blob = await zip.generateAsync({ type: 'blob', compression: 'STORE' });
            const ext = state.results[0]?.ext || 'jpg';

            downloadBlob(blob, `${zipBase}-${ext}.zip`);
            setExportStatus(`ZIP siap (${formatBytes(blob.size)}).`, 'success');
        } catch (error) {
            console.error(error);
            setExportStatus(error.message || 'Gagal membuat ZIP.', 'error');
        } finally {
            state.zipping = false;
            updateActions();
        }
    };

    bindDropzone(dropzone, input, (files) => handleFile(files[0]));

    formatSelect?.addEventListener('change', () => {
        updateFormatUI();
        setExportStatus('', 'info');
    });

    convertButton?.addEventListener('click', convert);
    clearButton?.addEventListener('click', resetAll);
    downloadAll?.addEventListener('click', downloadZip);

    updateFormatUI();
    updateActions();
}
