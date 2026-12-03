import JSZip from 'jszip';
import { PDFDocument, degrees } from 'pdf-lib';
import { getDocument, GlobalWorkerOptions } from 'pdfjs-dist';
import pdfWorkerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
import { bindDropzone, downloadBlob, formatBytes, sanitizeFilename, setStatus } from './shared.js';

GlobalWorkerOptions.workerSrc = pdfWorkerUrl;

const MAX_FILE_BYTES = 100 * 1024 * 1024;
const MAX_PAGES = 500;
const THUMB_WIDTH = 160;

export function init() {
    const root = document.querySelector('[data-tool="pdf-split-organize"]');

    if (!root) {
        return;
    }

    const input = root.querySelector('#pso-input');
    const dropzone = root.querySelector('#pso-dropzone');
    const status = root.querySelector('#pso-status');
    const loader = root.querySelector('#pso-loader');
    const loaderText = root.querySelector('#pso-loader-text');
    const loaderBar = root.querySelector('#pso-loader-bar');
    const loaderProgress = root.querySelector('#pso-loader-progress');
    const workspace = root.querySelector('#pso-workspace');
    const fileName = root.querySelector('#pso-file-name');
    const summary = root.querySelector('#pso-summary');
    const selection = root.querySelector('#pso-selection');
    const pagesGrid = root.querySelector('#pso-pages');
    const empty = root.querySelector('#pso-empty');
    const selectAll = root.querySelector('#pso-select-all');
    const clearSelection = root.querySelector('#pso-clear-selection');
    const reset = root.querySelector('#pso-reset');
    const downloadPdf = root.querySelector('#pso-download-pdf');
    const splitPages = root.querySelector('#pso-split-pages');
    const rangeInput = root.querySelector('#pso-range');
    const splitRange = root.querySelector('#pso-split-range');
    const exportStatus = root.querySelector('#pso-export-status');
    const exportProgressWrap = root.querySelector('#pso-export-progress-wrap');
    const exportProgress = root.querySelector('#pso-export-progress');

    const state = {
        file: null,
        sourceBytes: null,
        sourceDoc: null,
        pdfjsDoc: null,
        pages: [],
        sourcePages: [],
        busy: false,
        loadToken: 0,
    };

    const setPsoStatus = (message, value = 'info') => setStatus(status, message, value);
    const setExport = (message, value = 'info') => setStatus(exportStatus, message, value);

    const selectedPages = () => state.pages.filter((page) => page.selected);

    const revokeThumbnails = () => {
        state.sourcePages.forEach((page) => {
            if (page.thumbUrl) {
                URL.revokeObjectURL(page.thumbUrl);
            }
        });
    };

    const destroyDocuments = () => {
        if (state.pdfjsDoc) {
            state.pdfjsDoc.destroy().catch(() => {});
        }

        state.pdfjsDoc = null;
        state.sourceDoc = null;
    };

    const resetAll = () => {
        revokeThumbnails();
        destroyDocuments();
        state.file = null;
        state.sourceBytes = null;
        state.pages = [];
        state.sourcePages = [];
        pagesGrid.replaceChildren();
        workspace.classList.add('hidden');
        loader.classList.add('hidden');
        empty.classList.add('hidden');
        fileName.textContent = '';
        summary.textContent = 'Belum ada file.';
        selection.textContent = '';
        rangeInput.value = '';
        exportProgressWrap.classList.add('hidden');
        setPsoStatus('', 'info');
        setExport('', 'info');
        setProgress(0);
    };

    const setProgress = (percent) => {
        const value = Math.max(0, Math.min(100, Math.round(percent)));
        loaderBar.style.width = `${value}%`;
        loaderBar.parentElement.setAttribute('aria-valuenow', String(value));
        loaderProgress.textContent = `${value}%`;
    };

    const setExportProgress = (percent) => {
        const value = Math.max(0, Math.min(100, Math.round(percent)));
        exportProgressWrap.classList.toggle('hidden', value === 0);
        exportProgress.style.width = `${value}%`;
        exportProgressWrap.setAttribute('aria-valuenow', String(value));
    };

    const setBusy = (busy, message = '') => {
        state.busy = busy;
        const disabled = busy || selectedPages().length === 0;

        downloadPdf.disabled = disabled;
        splitPages.disabled = disabled;
        splitRange.disabled = disabled || rangeInput.value.trim() === '';
        selectAll.disabled = busy;
        clearSelection.disabled = busy;
        reset.disabled = busy;

        if (message) {
            setExport(message, 'info');
        }

        renderPages();
    };

    const updateSelection = () => {
        const selected = selectedPages().length;
        selection.textContent = `${selected} dari ${state.pages.length} halaman dipilih`;
        downloadPdf.disabled = state.busy || selected === 0;
        splitPages.disabled = state.busy || selected === 0;
        splitRange.disabled = state.busy || selected === 0 || rangeInput.value.trim() === '';
        empty.classList.toggle('hidden', state.pages.length !== 0);
    };

    const iconButton = (label, ariaLabel, onClick) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.setAttribute('aria-label', ariaLabel);
        button.className = 'flex h-8 w-8 items-center justify-center border border-slate-200 text-xs font-bold text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700';
        button.disabled = state.busy;
        button.addEventListener('click', onClick);

        return button;
    };

    const renderPages = () => {
        pagesGrid.replaceChildren();

        state.pages.forEach((page, index) => {
            const card = document.createElement('article');
            card.className = 'pso-page-card editorial-card overflow-hidden';
            card.setAttribute('aria-label', `Halaman ${page.sourceIndex + 1}`);

            const thumbWrap = document.createElement('div');
            thumbWrap.className = 'relative overflow-hidden bg-slate-100 dark:bg-[#0b0f17]';

            const thumb = document.createElement('img');
            thumb.className = 'pso-thumb';
            thumb.src = page.thumbUrl;
            thumb.alt = `Thumbnail halaman ${page.sourceIndex + 1}`;
            thumb.style.transform = `rotate(${page.rotation}deg)`;
            thumb.style.transition = 'transform .2s ease';

            const badge = document.createElement('span');
            badge.className = 'absolute left-2 top-2 bg-[#0b0f17]/85 px-2 py-1 text-[10px] font-mono font-bold text-white';
            badge.textContent = `HAL ${page.sourceIndex + 1}`;

            const checkLabel = document.createElement('label');
            checkLabel.className = 'absolute right-2 top-2 flex h-7 w-7 cursor-pointer items-center justify-center bg-white shadow dark:bg-[#131924]';
            checkLabel.setAttribute('aria-label', `Pilih halaman ${page.sourceIndex + 1}`);

            const check = document.createElement('input');
            check.type = 'checkbox';
            check.className = 'checkbox checkbox-primary checkbox-sm';
            check.checked = page.selected;
            check.disabled = state.busy;
            check.addEventListener('change', () => {
                page.selected = check.checked;
                updateSelection();
            });

            checkLabel.appendChild(check);
            thumbWrap.append(thumb, badge, checkLabel);

            const controls = document.createElement('div');
            controls.className = 'flex items-center justify-between gap-1 border-t border-slate-200 p-2 dark:border-slate-800';

            const rotateLeft = iconButton('⟲', `Putar kiri halaman ${page.sourceIndex + 1}`, () => {
                page.rotation = (page.rotation + 270) % 360;
                renderPages();
            });
            const rotateRight = iconButton('⟳', `Putar kanan halaman ${page.sourceIndex + 1}`, () => {
                page.rotation = (page.rotation + 90) % 360;
                renderPages();
            });
            const up = iconButton('↑', 'Naikkan urutan', () => {
                if (index === 0) {
                    return;
                }

                [state.pages[index - 1], state.pages[index]] = [state.pages[index], state.pages[index - 1]];
                renderPages();
            });
            up.disabled = state.busy || index === 0;

            const down = iconButton('↓', 'Turunkan urutan', () => {
                if (index === state.pages.length - 1) {
                    return;
                }

                [state.pages[index + 1], state.pages[index]] = [state.pages[index], state.pages[index + 1]];
                renderPages();
            });
            down.disabled = state.busy || index === state.pages.length - 1;

            const remove = iconButton('✕', `Hapus halaman ${page.sourceIndex + 1} dari hasil`, () => {
                state.pages.splice(index, 1);
                updateSelection();
                renderPages();
            });

            const moveGroup = document.createElement('div');
            moveGroup.className = 'flex items-center gap-1';
            moveGroup.append(up, down);

            controls.append(rotateLeft, rotateRight, moveGroup, remove);
            card.append(thumbWrap, controls);
            pagesGrid.appendChild(card);
        });

        updateSelection();
    };

    const createPdf = async (items) => {
        const output = await PDFDocument.create();
        const copied = await output.copyPages(state.sourceDoc, items.map((page) => page.sourceIndex));

        copied.forEach((pdfPage, index) => {
            const item = items[index];
            const current = pdfPage.getRotation().angle;
            pdfPage.setRotation(degrees((current + item.rotation) % 360));
            output.addPage(pdfPage);
        });

        return output.save({ useObjectStreams: true });
    };

    const baseName = () => sanitizeFilename(
        (state.file?.name || 'dokumen').replace(/\.pdf$/i, ''),
        'dokumen'
    );

    const outputName = (suffix) => `${baseName()}-${suffix}.pdf`;

    const downloadSelected = async () => {
        const selected = selectedPages();

        if (!selected.length || state.busy) {
            return;
        }

        setBusy(true, 'Menyiapkan PDF...');
        setExportProgress(20);

        try {
            const bytes = await createPdf(selected);
            setExportProgress(100);
            downloadBlob(new Blob([bytes], { type: 'application/pdf' }), outputName('organized'));
            setExport('PDF berhasil dibuat.', 'success');
        } catch (error) {
            console.error(error);
            setExport('Gagal membuat PDF.', 'error');
        } finally {
            setBusy(false);
            setExportProgress(0);
        }
    };

    const splitPerPage = async () => {
        const selected = selectedPages();

        if (!selected.length || state.busy) {
            return;
        }

        setBusy(true, 'Menyiapkan split per halaman...');

        try {
            const results = [];

            for (let index = 0; index < selected.length; index += 1) {
                const page = selected[index];
                const bytes = await createPdf([page]);
                results.push({
                    name: outputName(`halaman-${String(page.sourceIndex + 1).padStart(2, '0')}`),
                    bytes,
                });
                setExportProgress(((index + 1) / selected.length) * 100);
            }

            if (results.length === 1) {
                downloadBlob(new Blob([results[0].bytes], { type: 'application/pdf' }), results[0].name);
            } else {
                const zip = new JSZip();

                results.forEach((result) => {
                    zip.file(result.name, result.bytes);
                });

                const blob = await zip.generateAsync({ type: 'blob' });
                downloadBlob(blob, `${baseName()}-split.zip`);
            }

            setExport('Split per halaman berhasil.', 'success');
        } catch (error) {
            console.error(error);
            setExport('Gagal membuat split per halaman.', 'error');
        } finally {
            setBusy(false);
            setExportProgress(0);
        }
    };

    const parseRange = () => {
        const raw = rangeInput.value.trim();

        if (!raw) {
            return { ranges: [], error: 'Masukkan range halaman terlebih dahulu.' };
        }

        const tokens = raw.split(',').map((token) => token.trim()).filter(Boolean);
        const pageCount = state.sourcePages.length;
        const ranges = [];

        for (const token of tokens) {
            const match = token.match(/^(\d+)(?:\s*-\s*(\d+))?$/);

            if (!match) {
                return { ranges: [], error: `Format "${token}" tidak valid. Gunakan contoh 1-3, 5, 8-10.` };
            }

            const start = Number(match[1]);
            const end = Number(match[2] || match[1]);

            if (start < 1 || end > pageCount || start > end) {
                return { ranges: [], error: `Range "${token}" di luar 1–${pageCount}.` };
            }

            const pages = [];

            for (let number = start; number <= end; number += 1) {
                pages.push(number);
            }

            ranges.push({ label: `${start}-${end}`, pages });
        }

        return { ranges, error: '' };
    };

    const splitByRange = async () => {
        if (state.busy || !state.pages.length) {
            return;
        }

        const { ranges, error } = parseRange();

        if (error) {
            setExport(error, 'error');
            return;
        }

        const available = new Map(state.pages.map((page) => [page.sourceIndex + 1, page]));
        const prepared = ranges
            .map((range) => ({
                ...range,
                items: range.pages.map((number) => available.get(number)).filter(Boolean),
            }))
            .filter((range) => range.items.length > 0);

        if (!prepared.length) {
            setExport('Tidak ada halaman valid yang tersisa di workspace.', 'error');
            return;
        }

        setBusy(true, 'Menyiapkan split berdasarkan range...');

        try {
            const results = [];

            for (let index = 0; index < prepared.length; index += 1) {
                const range = prepared[index];
                const bytes = await createPdf(range.items);
                results.push({
                    name: outputName(`range-${range.label}`),
                    bytes,
                });
                setExportProgress(((index + 1) / prepared.length) * 100);
            }

            if (results.length === 1) {
                downloadBlob(new Blob([results[0].bytes], { type: 'application/pdf' }), results[0].name);
            } else {
                const zip = new JSZip();

                results.forEach((result) => {
                    zip.file(result.name, result.bytes);
                });

                const blob = await zip.generateAsync({ type: 'blob' });
                downloadBlob(blob, `${baseName()}-range.zip`);
            }

            setExport('Split berdasarkan range berhasil.', 'success');
        } catch (error) {
            console.error(error);
            setExport('Gagal membuat split berdasarkan range.', 'error');
        } finally {
            setBusy(false);
            setExportProgress(0);
        }
    };

    const loadPdf = async (file) => {
        if (!file || state.busy) {
            return;
        }

        if (!/\.pdf$/i.test(file.name) || (file.type && file.type !== 'application/pdf')) {
            setPsoStatus('File harus berformat PDF.', 'error');
            return;
        }

        if (file.size > MAX_FILE_BYTES) {
            setPsoStatus(`Ukuran PDF maksimal ${formatBytes(MAX_FILE_BYTES)}.`, 'error');
            return;
        }

        const token = ++state.loadToken;
        loader.classList.remove('hidden');
        setPsoStatus('', 'info');
        loaderText.textContent = 'Membaca PDF...';
        setProgress(2);

        let nextDoc = null;
        let nextPdfDoc = null;
        const nextPages = [];

        try {
            const bytes = await file.arrayBuffer();

            if (new TextDecoder().decode(bytes.slice(0, 5)) !== '%PDF-') {
                throw new Error('File bukan PDF yang valid.');
            }

            nextDoc = await PDFDocument.load(bytes, { ignoreEncryption: false });
            nextPdfDoc = await getDocument({ data: bytes.slice(0) }).promise;

            if (nextPdfDoc.numPages > MAX_PAGES) {
                throw new Error(`Maksimal ${MAX_PAGES} halaman per file.`);
            }

            for (let pageNumber = 1; pageNumber <= nextPdfDoc.numPages; pageNumber += 1) {
                if (token !== state.loadToken) {
                    throw new Error('Pemuatan dibatalkan.');
                }

                const pdfPage = await nextPdfDoc.getPage(pageNumber);
                const viewport = pdfPage.getViewport({ scale: 1 });
                const scale = THUMB_WIDTH / viewport.width;
                const renderViewport = pdfPage.getViewport({ scale: scale * 2 });
                const canvas = document.createElement('canvas');
                const context = canvas.getContext('2d');

                canvas.width = Math.ceil(renderViewport.width);
                canvas.height = Math.ceil(renderViewport.height);

                await pdfPage.render({ canvasContext: context, viewport: renderViewport }).promise;

                const blob = await new Promise((resolve, reject) => {
                    canvas.toBlob((value) => (value ? resolve(value) : reject(new Error('Gagal membuat thumbnail.'))), 'image/png');
                });

                nextPages.push({
                    id: `p-${pageNumber}`,
                    sourceIndex: pageNumber - 1,
                    rotation: 0,
                    selected: true,
                    thumbUrl: URL.createObjectURL(blob),
                });

                pdfPage.cleanup();
                canvas.width = 0;
                canvas.height = 0;
                loaderText.textContent = `Membuat thumbnail ${pageNumber} dari ${nextPdfDoc.numPages}...`;
                setProgress(5 + ((pageNumber / nextPdfDoc.numPages) * 90));
                await new Promise((resolve) => window.setTimeout(resolve, 0));
            }

            if (token !== state.loadToken) {
                throw new Error('Pemuatan dibatalkan.');
            }

            resetAll();
            state.file = file;
            state.sourceBytes = bytes;
            state.sourceDoc = nextDoc;
            state.pdfjsDoc = nextPdfDoc;
            state.sourcePages = nextPages;
            state.pages = nextPages.map((page) => ({ ...page, selected: true, rotation: 0 }));
            nextDoc = null;
            nextPdfDoc = null;

            fileName.textContent = file.name;
            summary.textContent = `${nextPdfDoc?.numPages || state.pages.length} halaman · ${formatBytes(file.size)}`;
            workspace.classList.remove('hidden');
            loader.classList.add('hidden');
            setPsoStatus(`PDF siap: ${state.pages.length} halaman.`, 'success');
            renderPages();
            setProgress(100);
        } catch (error) {
            console.error(error);

            if (nextPdfDoc) {
                nextPdfDoc.destroy().catch(() => {});
            }

            nextPages.forEach((page) => URL.revokeObjectURL(page.thumbUrl));
            loader.classList.add('hidden');
            setProgress(0);
            setPsoStatus(error?.message || 'Gagal membaca PDF. Pastikan file valid dan tidak terenkripsi.', 'error');
        }
    };

    selectAll.addEventListener('click', () => {
        if (state.busy) {
            return;
        }

        state.pages.forEach((page) => { page.selected = true; });
        renderPages();
    });

    clearSelection.addEventListener('click', () => {
        if (state.busy) {
            return;
        }

        state.pages.forEach((page) => { page.selected = false; });
        renderPages();
    });

    reset.addEventListener('click', () => {
        if (state.busy || !state.sourcePages.length) {
            return;
        }

        state.pages = state.sourcePages.map((page) => ({ ...page, selected: true, rotation: 0 }));
        renderPages();
        setExport('', 'info');
    });

    downloadPdf.addEventListener('click', downloadSelected);
    splitPages.addEventListener('click', splitPerPage);
    splitRange.addEventListener('click', splitByRange);
    rangeInput.addEventListener('input', () => {
        splitRange.disabled = state.busy || selectedPages().length === 0 || rangeInput.value.trim() === '';
    });

    bindDropzone(dropzone, input, (files) => loadPdf(files[0]));
}
