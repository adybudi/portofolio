import { bindDropzone, downloadBlob, formatBytes, sanitizeFilename, setStatus } from './shared.js';
import { SCAN_FILTERS, applyScanFilter, buildSmallCanvas } from './scanner-filters.js';
import { buildPdf } from './scanner-pdf.js';

const MAX_FILE_BYTES = 25 * 1024 * 1024;
const MAX_TOTAL_BYTES = 200 * 1024 * 1024;
const MAX_PAGES = 30;
const MAX_SCAN_DIMENSION = 2600;
const MIN_DIMENSION = 300;
const MIN_LOADER_MS = 700;
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const STAGE_LABELS = {
    decode: 'Menyiapkan gambar...',
    prepare: 'Menyesuaikan ukuran & orientasi...',
    encode: 'Mengoptimalkan hasil scan...',
    filter: 'Menyiapkan halaman...',
};

export function init() {
    const root = document.querySelector('[data-tool="scanner"]');

    if (!root) {
        return;
    }

    const $ = (selector) => root.querySelector(selector);

    const modePicker = $('#scanner-mode-picker');
    const modeSingle = $('#scanner-mode-single');
    const modeBatch = $('#scanner-mode-batch');

    const uploadPanel = $('#scanner-upload-panel');
    const uploadTitle = $('#scanner-upload-title');
    const uploadHint = $('#scanner-upload-hint');
    const changeModeButton = $('#scanner-change-mode');
    const dropzone = $('#scanner-dropzone');
    const input = $('#scanner-input');
    const cameraInput = $('#scanner-camera-input');
    const cameraButton = $('#scanner-camera-button');
    const dropzoneHint = $('#scanner-dropzone-hint');
    const uploadSummary = $('#scanner-upload-summary');
    const uploadStatus = $('#scanner-upload-status');

    const loader = $('#scanner-loader');
    const loaderThumb = $('#scanner-loader-thumb');
    const loaderTitle = $('#scanner-loader-title');
    const loaderDetail = $('#scanner-loader-detail');
    const loaderBar = $('#scanner-loader-bar');
    const loaderBarWrap = $('#scanner-loader-bar-wrap');
    const loaderProgress = $('#scanner-loader-progress');

    const workspace = $('#scanner-workspace');
    const viewer = $('#scanner-viewer-canvas');
    const pageLabel = $('#scanner-page-label');
    const pageCount = $('#scanner-page-count');
    const zoomButton = $('#scanner-zoom-button');
    const filterBar = $('#scanner-filter-bar');
    const applyAll = $('#scanner-apply-all');
    const pagesCard = $('#scanner-pages-card');
    const pageStrip = $('#scanner-page-strip');
    const stripCount = $('#scanner-strip-count');
    const addPagesButton = $('#scanner-add-pages');
    const addPagesCardButton = $('#scanner-add-pages-card');
    const rotateLeft = $('#scanner-rotate-left');
    const rotateRight = $('#scanner-rotate-right');
    const moveLeft = $('#scanner-move-left');
    const moveRight = $('#scanner-move-right');
    const deletePage = $('#scanner-delete-page');
    const resetButton = $('#scanner-reset');
    const scanStatus = $('#scanner-status');

    const paperSize = $('#scanner-paper-size');
    const marginSize = $('#scanner-margin');
    const quality = $('#scanner-quality');
    const orientation = $('#scanner-orientation');
    const downloadPdf = $('#scanner-download-pdf');
    const printPdf = $('#scanner-print-pdf');
    const exportStatus = $('#scanner-export-status');

    const zoomModal = $('#scanner-zoom-modal');
    const zoomImage = $('#scanner-zoom-image');
    const zoomClose = $('#scanner-zoom-close');

    const state = {
        mode: null,
        pages: [],
        selectedId: null,
        activeFilter: 'auto',
        busy: false,
        sequence: 0,
        operationToken: 0,
    };

    let loaderObjectUrl = null;
    let zoomObjectUrl = null;

    const selectedPage = () => state.pages.find((page) => page.id === state.selectedId) || null;
    const selectedIndex = () => state.pages.findIndex((page) => page.id === state.selectedId);

    const delay = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms));

    const setScanStatus = (message, status = 'info') => setStatus(scanStatus, message, status);
    const setExportStatus = (message, status = 'info') => setStatus(exportStatus, message, status);
    const setUploadStatus = (message, status = 'info') => setStatus(uploadStatus, message, status);

    const createCanvas = (width, height) => {
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(width));
        canvas.height = Math.max(1, Math.round(height));

        return canvas;
    };

    const canvasToBlob = (canvas, type, qualityValue) => new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (blob) {
                resolve(blob);
                return;
            }

            reject(new Error('Gagal mengolah gambar.'));
        }, type, qualityValue);
    });

    const loadImage = (url) => new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('Gambar tidak dapat dibaca.'));
        image.src = url;
    });

    const sourceSize = (source) => ({
        width: source.width || source.naturalWidth || 0,
        height: source.height || source.naturalHeight || 0,
    });

    const decodeImage = async (file) => {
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
                // Fall back to <img> decoding below.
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

    const drawCapped = (source, maxDimension) => {
        const { width, height } = sourceSize(source);
        const scale = Math.min(1, maxDimension / Math.max(width, height));
        const canvas = createCanvas(width * scale, height * scale);
        const context = canvas.getContext('2d');

        if (!context) {
            throw new Error('Canvas tidak tersedia di browser ini.');
        }

        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';
        context.drawImage(source, 0, 0, canvas.width, canvas.height);

        return canvas;
    };

    const makeThumbnail = (canvas) => {
        const small = buildSmallCanvas(canvas, 110);
        const dataUrl = small.toDataURL('image/jpeg', 0.72);
        small.width = 0;
        small.height = 0;

        return dataUrl;
    };

    const releasePageResources = (page) => {
        if (page.baseImage) {
            page.baseImage.src = '';
            page.baseImage = null;
        }

        if (page.rotatedCanvas) {
            page.rotatedCanvas.width = 0;
            page.rotatedCanvas.height = 0;
            page.rotatedCanvas = null;
        }

        if (page.canvas) {
            page.canvas.width = 0;
            page.canvas.height = 0;
            page.canvas = null;
        }

        page.canvasFilter = null;
        page.canvasRotation = null;
        page.previewCache = {};
    };

    const totalBytes = () => state.pages.reduce((sum, page) => sum + (page.size || 0), 0);

    const updateSummary = () => {
        if (uploadSummary) {
            uploadSummary.textContent = state.pages.length
                ? `${state.pages.length} halaman · ${formatBytes(totalBytes())}`
                : 'Belum ada gambar.';
        }

        if (stripCount) {
            stripCount.textContent = `${state.pages.length} halaman`;
        }

        if (pageCount) {
            pageCount.textContent = `${state.pages.length} halaman`;
        }
    };

    const updateActions = () => {
        const hasPages = state.pages.length > 0;
        const hasSelection = Boolean(selectedPage());
        const disabled = state.busy || !hasSelection;

        [rotateLeft, rotateRight, moveLeft, moveRight, deletePage, zoomButton].forEach((element) => {
            if (element) {
                element.disabled = disabled;
            }
        });

        [downloadPdf, printPdf].forEach((element) => {
            if (element) {
                element.disabled = state.busy || !hasPages;
            }
        });

        if (applyAll) {
            applyAll.disabled = state.busy || !hasPages;
        }

        if (addPagesButton) {
            addPagesButton.disabled = state.busy;
            addPagesButton.textContent = state.mode === 'single' ? 'Ganti Gambar' : 'Tambah Halaman';
        }

        if (addPagesCardButton) {
            addPagesCardButton.disabled = state.busy;
        }

        if (resetButton) {
            resetButton.disabled = state.busy;
        }

        if (pagesCard) {
            pagesCard.classList.toggle('hidden', state.mode === 'single');
        }

        if (moveLeft) {
            moveLeft.classList.toggle('hidden', state.mode === 'single');
        }

        if (moveRight) {
            moveRight.classList.toggle('hidden', state.mode === 'single');
        }

        if (deletePage) {
            deletePage.classList.toggle('hidden', state.mode === 'single');
        }

        if (applyAll) {
            applyAll.classList.toggle('hidden', state.mode === 'single');
        }

        updateSummary();
    };

    const setBusy = (busy) => {
        state.busy = busy;
        updateActions();

        if (filterBar) {
            filterBar.classList.toggle('pointer-events-none', busy);
            filterBar.classList.toggle('opacity-60', busy);
        }

        if (pageStrip) {
            pageStrip.classList.toggle('pointer-events-none', busy);
            pageStrip.classList.toggle('opacity-60', busy);
        }

        [modeSingle, modeBatch, changeModeButton, cameraButton].forEach((element) => {
            if (element) {
                element.disabled = busy;
            }
        });
    };

    const showModePicker = () => {
        modePicker?.classList.remove('hidden');
        uploadPanel?.classList.add('hidden');
        loader?.classList.add('hidden');
        workspace?.classList.add('hidden');
    };

    const showUploadPanel = () => {
        modePicker?.classList.add('hidden');
        uploadPanel?.classList.remove('hidden');
        loader?.classList.add('hidden');
        workspace?.classList.add('hidden');
    };

    const showWorkspace = () => {
        modePicker?.classList.add('hidden');
        uploadPanel?.classList.add('hidden');
        loader?.classList.add('hidden');
        workspace?.classList.remove('hidden');
        updateActions();
    };

    const updateModeUI = () => {
        const isSingle = state.mode === 'single';

        if (uploadTitle) {
            uploadTitle.textContent = isSingle ? 'SINGLE SCAN' : 'BATCH SCAN';
        }

        if (uploadHint) {
            uploadHint.textContent = isSingle
                ? 'Pilih 1 gambar dokumen untuk dipindai.'
                : `Pilih 1–${MAX_PAGES} gambar dokumen. Urutan halaman bisa diatur setelah scan.`;
        }

        if (dropzoneHint) {
            dropzoneHint.textContent = isSingle
                ? '1 gambar JPG, PNG, atau WebP · maks 25 MB'
                : `${MAX_PAGES} gambar JPG, PNG, atau WebP · maks 25 MB per file · total 200 MB`;
        }

        if (input) {
            input.multiple = !isSingle;
        }

        if (applyAll) {
            applyAll.classList.toggle('hidden', isSingle);
        }

        updateActions();
    };

    const setLoaderThumb = (file) => {
        if (!loaderThumb) {
            return;
        }

        if (loaderObjectUrl) {
            URL.revokeObjectURL(loaderObjectUrl);
            loaderObjectUrl = null;
        }

        if (!file) {
            loaderThumb.removeAttribute('src');
            return;
        }

        loaderObjectUrl = URL.createObjectURL(file);
        loaderThumb.src = loaderObjectUrl;
    };

    const updateLoader = (index, total, fraction, label) => {
        const percent = Math.round(((index + Math.min(1, Math.max(0, fraction))) / Math.max(1, total)) * 100);

        if (loaderTitle) {
            loaderTitle.textContent = `Memindai halaman ${index + 1} dari ${total}`;
        }

        if (loaderDetail) {
            loaderDetail.textContent = label || 'Memproses gambar...';
        }

        if (loaderBar) {
            loaderBar.style.width = `${percent}%`;
        }

        if (loaderProgress) {
            loaderProgress.textContent = `${percent}%`;
        }

        if (loaderBarWrap) {
            loaderBarWrap.setAttribute('aria-valuenow', String(percent));
        }
    };

    const showLoader = () => {
        modePicker?.classList.add('hidden');
        uploadPanel?.classList.add('hidden');
        workspace?.classList.add('hidden');
        loader?.classList.remove('hidden');
    };

    const hideLoader = () => {
        loader?.classList.add('hidden');
        setLoaderThumb(null);

        if (loaderObjectUrl) {
            URL.revokeObjectURL(loaderObjectUrl);
            loaderObjectUrl = null;
        }
    };

    const scanOne = async (file, onStage) => {
        if (!ACCEPTED_TYPES.includes(file.type)) {
            throw new Error('Format tidak didukung.');
        }

        onStage(0.05, STAGE_LABELS.decode);
        const decoded = await decodeImage(file);
        let canvas = null;

        try {
            onStage(0.35, STAGE_LABELS.prepare);
            canvas = drawCapped(decoded.source, MAX_SCAN_DIMENSION);
        } finally {
            decoded.cleanup?.();
        }

        try {
            const lowQuality = canvas.width < MIN_DIMENSION || canvas.height < MIN_DIMENSION;

            onStage(0.68, STAGE_LABELS.encode);
            const baseBlob = await canvasToBlob(canvas, 'image/jpeg', 0.92);
            const thumbUrl = makeThumbnail(canvas);

            onStage(1, STAGE_LABELS.filter);

            state.sequence += 1;

            return {
                id: `scan-page-${Date.now()}-${state.sequence}`,
                fileName: file.name,
                size: file.size,
                sourceWidth: canvas.width,
                sourceHeight: canvas.height,
                baseBlob,
                baseImage: null,
                rotatedCanvas: null,
                canvas: null,
                canvasFilter: null,
                canvasRotation: null,
                rotation: 0,
                filter: state.activeFilter,
                thumbUrl,
                previewCache: {},
                lowQuality,
            };
        } finally {
            canvas.width = 0;
            canvas.height = 0;
        }
    };

    const scanAndAppend = async (files) => {
        setBusy(true);
        showLoader();
        setUploadStatus('', 'info');

        const startedAt = performance.now();
        const errors = [];
        let firstNewId = null;

        for (let index = 0; index < files.length; index += 1) {
            const file = files[index];
            setLoaderThumb(file);
            updateLoader(index, files.length, 0, STAGE_LABELS.decode);

            try {
                const page = await scanOne(file, (fraction, label) => {
                    updateLoader(index, files.length, fraction, label);
                });

                state.pages.push(page);

                if (!firstNewId) {
                    firstNewId = page.id;
                }
            } catch (error) {
                errors.push(`${file.name}: ${error.message}`);
            }
        }

        await delay(Math.max(0, MIN_LOADER_MS - (performance.now() - startedAt)));

        hideLoader();
        setBusy(false);

        if (!state.pages.length) {
            showUploadPanel();
            setUploadStatus(errors.join(' ') || 'Tidak ada gambar yang bisa diproses.', 'error');
            return;
        }

        showWorkspace();
        updateModeUI();
        await selectPage(firstNewId || state.pages[0].id);

        const lowQualityCount = state.pages.filter((page) => page.lowQuality).length;
        const messages = [`${state.pages.length} halaman siap.`];

        if (lowQualityCount) {
            messages.push(`${lowQualityCount} gambar beresolusi rendah.`);
        }

        if (errors.length) {
            messages.push(`${errors.length} file dilewati.`);
        }

        setScanStatus(messages.join(' '), errors.length || lowQualityCount ? 'warning' : 'success');
    };

    const handleFiles = async (fileList) => {
        if (state.busy) {
            return;
        }

        let files = Array.from(fileList || []);

        if (!files.length) {
            return;
        }

        if (state.mode === 'single') {
            files = files.slice(0, 1);

            if (state.pages.length) {
                state.pages.forEach((page) => releasePageResources(page));
                state.pages = [];
                state.selectedId = null;
                state.operationToken += 1;
            }
        }

        const accepted = [];
        const skipped = [];
        let runningTotal = totalBytes();

        files.forEach((file) => {
            if (state.pages.length + accepted.length >= MAX_PAGES) {
                skipped.push(`${file.name} (maks ${MAX_PAGES} halaman)`);
                return;
            }

            if (!ACCEPTED_TYPES.includes(file.type)) {
                skipped.push(`${file.name} (format)`);
                return;
            }

            if (file.size > MAX_FILE_BYTES) {
                skipped.push(`${file.name} (lebih dari 25 MB)`);
                return;
            }

            if (runningTotal + file.size > MAX_TOTAL_BYTES) {
                skipped.push(`${file.name} (total melebihi 200 MB)`);
                return;
            }

            runningTotal += file.size;
            accepted.push(file);
        });

        if (skipped.length) {
            setUploadStatus(`${skipped.length} file dilewati: ${skipped.slice(0, 3).join(', ')}${skipped.length > 3 ? '...' : ''}`, 'warning');
        } else {
            setUploadStatus(`${accepted.length} gambar siap dipindai...`, 'info');
        }

        if (!accepted.length) {
            setUploadStatus(
                skipped.length
                    ? `Tidak ada file yang bisa diproses. ${skipped.slice(0, 3).join(', ')}`
                    : 'Pilih gambar terlebih dahulu.',
                'error'
            );
            return;
        }

        await scanAndAppend(accepted);
    };

    const selectMode = (mode) => {
        state.mode = mode;
        state.activeFilter = 'auto';
        setUploadStatus('', 'info');
        showUploadPanel();
        updateModeUI();
    };

    const loadBaseImage = async (page) => {
        if (page.baseImage) {
            return page.baseImage;
        }

        const url = URL.createObjectURL(page.baseBlob);

        try {
            const image = await loadImage(url);
            page.baseImage = image;

            return image;
        } finally {
            URL.revokeObjectURL(url);
        }
    };

    const buildRotatedCanvas = async (page) => {
        const image = await loadBaseImage(page);
        const width = image.naturalWidth || image.width;
        const height = image.naturalHeight || image.height;
        const rotation = ((page.rotation % 360) + 360) % 360;
        const swapped = rotation === 90 || rotation === 270;
        const canvas = createCanvas(swapped ? height : width, swapped ? width : height);
        const context = canvas.getContext('2d');

        if (!context) {
            throw new Error('Canvas tidak tersedia di browser ini.');
        }

        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';
        context.save();

        if (rotation === 90) {
            context.translate(canvas.width, 0);
            context.rotate(Math.PI / 2);
        } else if (rotation === 180) {
            context.translate(canvas.width, canvas.height);
            context.rotate(Math.PI);
        } else if (rotation === 270) {
            context.translate(0, canvas.height);
            context.rotate(-Math.PI / 2);
        }

        context.drawImage(image, 0, 0, width, height);
        context.restore();

        return canvas;
    };

    const ensurePageCanvas = async (page, { force = false } = {}) => {
        if (
            !force
            && page.canvas
            && page.canvasFilter === page.filter
            && page.canvasRotation === page.rotation
        ) {
            return page.canvas;
        }

        if (!page.rotatedCanvas || page.rotatedCanvasRotation !== page.rotation) {
            if (page.rotatedCanvas) {
                page.rotatedCanvas.width = 0;
                page.rotatedCanvas.height = 0;
            }

            page.rotatedCanvas = await buildRotatedCanvas(page);
            page.rotatedCanvasRotation = page.rotation;
        }

        if (page.canvas && page.canvas !== page.rotatedCanvas) {
            page.canvas.width = 0;
            page.canvas.height = 0;
        }

        page.canvas = await applyScanFilter(page.rotatedCanvas, page.filter);
        page.canvasFilter = page.filter;
        page.canvasRotation = page.rotation;

        return page.canvas;
    };

    const renderViewer = (page) => {
        if (!viewer || !page?.canvas) {
            return;
        }

        const context = viewer.getContext('2d');

        if (!context) {
            return;
        }

        viewer.width = page.canvas.width;
        viewer.height = page.canvas.height;
        context.clearRect(0, 0, viewer.width, viewer.height);
        context.drawImage(page.canvas, 0, 0);
    };

    const updatePageLabels = () => {
        const index = selectedIndex();

        if (pageLabel) {
            pageLabel.textContent = index >= 0
                ? `Halaman ${index + 1} dari ${state.pages.length}`
                : 'Belum ada halaman';
        }

        updateSummary();
    };

    const renderPageStrip = () => {
        if (!pageStrip) {
            return;
        }

        pageStrip.replaceChildren();

        state.pages.forEach((page, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.pageId = page.id;
            button.className = 'scanner-thumb group relative shrink-0 border-2 bg-white p-1 transition-colors';
            button.setAttribute('aria-label', `Halaman ${index + 1}`);
            button.setAttribute('title', `Halaman ${index + 1}`);

            if (page.id === state.selectedId) {
                button.classList.add('border-[#0096c7]');
                button.setAttribute('aria-current', 'true');
            } else {
                button.classList.add('border-slate-200', 'dark:border-slate-700');
                button.setAttribute('aria-current', 'false');
            }

            const image = document.createElement('img');
            image.src = page.thumbUrl;
            image.alt = `Thumbnail halaman ${index + 1}`;
            image.className = 'h-20 w-16 object-cover';
            image.loading = 'lazy';

            const label = document.createElement('span');
            label.className = 'absolute bottom-1 right-1 bg-black/70 px-1 text-[9px] font-bold text-white';
            label.textContent = String(index + 1);

            button.append(image, label);
            button.addEventListener('click', () => selectPage(page.id));
            pageStrip.appendChild(button);
        });

        window.requestAnimationFrame(() => {
            pageStrip.querySelector('[aria-current="true"]')?.scrollIntoView({ block: 'nearest', inline: 'center' });
        });
    };

    const updateFilterActiveStates = () => {
        const page = selectedPage();

        filterBar?.querySelectorAll('[data-filter]').forEach((button) => {
            const active = page && button.dataset.filter === page.filter;
            button.classList.toggle('border-[#0096c7]', Boolean(active));
            button.classList.toggle('ring-1', Boolean(active));
            button.classList.toggle('ring-[#0096c7]', Boolean(active));
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    };

    const buildFilterPreviews = async (page, token) => {
        if (!page.rotatedCanvas || !filterBar) {
            return;
        }

        const key = String(page.rotation);
        page.previewCache = page.previewCache || {};

        if (!page.previewCache[key]) {
            page.previewCache[key] = {};
        }

        const cache = page.previewCache[key];
        const previewSource = buildSmallCanvas(page.rotatedCanvas, 72);

        try {
            for (const filter of SCAN_FILTERS) {
                if (cache[filter.id]) {
                    const image = filterBar.querySelector(`[data-filter="${filter.id}"] img`);

                    if (image) {
                        image.src = cache[filter.id];
                    }

                    continue;
                }

                const result = await applyScanFilter(previewSource, filter.id);
                const dataUrl = result.toDataURL('image/jpeg', 0.72);
                cache[filter.id] = dataUrl;

                if (result !== previewSource) {
                    result.width = 0;
                    result.height = 0;
                }

                if (token !== state.operationToken) {
                    return;
                }

                const image = filterBar.querySelector(`[data-filter="${filter.id}"] img`);

                if (image) {
                    image.src = dataUrl;
                }
            }
        } finally {
            previewSource.width = 0;
            previewSource.height = 0;
        }
    };

    const renderFilterBar = (page) => {
        if (!filterBar) {
            return;
        }

        filterBar.replaceChildren();

        SCAN_FILTERS.forEach((filter) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.filter = filter.id;
            button.className = 'scanner-filter group border-2 border-slate-200 bg-white p-1 text-center transition-colors hover:border-[#0096c7] dark:border-slate-700 dark:bg-[#131924]';
            button.setAttribute('aria-label', `Filter ${filter.label}`);
            button.setAttribute('aria-pressed', page.filter === filter.id ? 'true' : 'false');

            if (page.filter === filter.id) {
                button.classList.add('border-[#0096c7]', 'ring-1', 'ring-[#0096c7]');
            }

            const frame = document.createElement('span');
            frame.className = 'block aspect-[3/4] w-full overflow-hidden bg-slate-100 dark:bg-slate-800';

            const image = document.createElement('img');
            image.alt = `Preview filter ${filter.label}`;
            image.className = 'h-full w-full object-cover';

            const preview = page.previewCache?.[String(page.rotation)]?.[filter.id];

            if (preview) {
                image.src = preview;
            }

            frame.appendChild(image);

            const label = document.createElement('span');
            label.className = 'mt-1 block text-[9px] font-bold uppercase tracking-wider text-subtext';
            label.textContent = filter.label;

            button.append(frame, label);
            button.addEventListener('click', () => applyFilter(filter.id));
            filterBar.appendChild(button);
        });
    };

    const selectPage = async (pageId) => {
        const page = state.pages.find((item) => item.id === pageId);

        if (!page) {
            return;
        }

        const token = ++state.operationToken;

        state.pages.forEach((item) => {
            if (item.id !== pageId) {
                releasePageResources(item);
            }
        });

        state.selectedId = pageId;
        state.activeFilter = page.filter;

        renderPageStrip();
        updatePageLabels();
        setBusy(true);
        setScanStatus('Memuat halaman...', 'info');

        try {
            await ensurePageCanvas(page);

            if (token !== state.operationToken) {
                return;
            }

            renderViewer(page);
            renderFilterBar(page);
            updateFilterActiveStates();
            await buildFilterPreviews(page, token);

            if (token !== state.operationToken) {
                return;
            }

            const index = selectedIndex();
            setScanStatus(`Halaman ${index + 1} siap. Pilih filter atau atur halaman.`, 'success');
        } catch (error) {
            console.error(error);

            if (token === state.operationToken) {
                setScanStatus(error.message || 'Gagal menampilkan halaman.', 'error');
            }
        } finally {
            if (token === state.operationToken) {
                setBusy(false);
            }
        }
    };

    const applyFilter = async (filterId) => {
        const page = selectedPage();

        if (!page || state.busy || page.filter === filterId) {
            return;
        }

        const filter = SCAN_FILTERS.find((item) => item.id === filterId);
        const token = ++state.operationToken;

        page.filter = filterId;
        state.activeFilter = filterId;
        setBusy(true);
        updateFilterActiveStates();
        setScanStatus(`Menerapkan filter ${filter?.label || filterId}...`, 'info');

        try {
            await ensurePageCanvas(page, { force: true });

            if (token !== state.operationToken) {
                return;
            }

            renderViewer(page);
            updateFilterActiveStates();
            setScanStatus(`Filter ${filter?.label || filterId} diterapkan.`, 'success');
        } catch (error) {
            console.error(error);

            if (token === state.operationToken) {
                setScanStatus(error.message || 'Gagal menerapkan filter.', 'error');
            }
        } finally {
            if (token === state.operationToken) {
                setBusy(false);
            }
        }
    };

    const applyFilterToAll = () => {
        const page = selectedPage();

        if (!page || state.busy) {
            return;
        }

        const filter = SCAN_FILTERS.find((item) => item.id === page.filter);

        state.pages.forEach((item) => {
            item.filter = page.filter;
        });

        setScanStatus(`Filter ${filter?.label || page.filter} diterapkan ke ${state.pages.length} halaman (dihitung saat ekspor).`, 'success');
    };

    const rotateSelected = async (delta) => {
        const page = selectedPage();

        if (!page || state.busy) {
            return;
        }

        const token = ++state.operationToken;
        const oldRotated = page.rotatedCanvas;
        const oldCanvas = page.canvas;

        page.rotation = ((page.rotation + delta) % 360 + 360) % 360;

        if (oldCanvas && oldCanvas !== oldRotated) {
            oldCanvas.width = 0;
            oldCanvas.height = 0;
        }

        if (oldRotated) {
            oldRotated.width = 0;
            oldRotated.height = 0;
        }

        page.rotatedCanvas = null;
        page.rotatedCanvasRotation = null;
        page.canvas = null;
        page.canvasFilter = null;
        page.canvasRotation = null;
        page.previewCache = {};

        setBusy(true);
        setScanStatus('Memutar halaman...', 'info');

        try {
            await ensurePageCanvas(page);

            if (token !== state.operationToken) {
                return;
            }

            renderViewer(page);
            renderFilterBar(page);
            updateFilterActiveStates();
            await buildFilterPreviews(page, token);

            if (token === state.operationToken) {
                setScanStatus('Halaman diputar.', 'success');
            }
        } catch (error) {
            console.error(error);

            if (token === state.operationToken) {
                setScanStatus(error.message || 'Gagal memutar halaman.', 'error');
            }
        } finally {
            if (token === state.operationToken) {
                setBusy(false);
            }
        }
    };

    const moveSelected = (delta) => {
        const index = selectedIndex();

        if (index < 0) {
            return;
        }

        const nextIndex = index + delta;

        if (nextIndex < 0 || nextIndex >= state.pages.length) {
            return;
        }

        const [page] = state.pages.splice(index, 1);
        state.pages.splice(nextIndex, 0, page);

        renderPageStrip();
        updatePageLabels();
        setScanStatus(`Halaman dipindah ke posisi ${nextIndex + 1}.`, 'success');
    };

    const resetPages = () => {
        state.pages.forEach((page) => releasePageResources(page));
        state.pages = [];
        state.selectedId = null;
        state.activeFilter = 'auto';
        state.operationToken += 1;

        if (viewer) {
            viewer.width = 1;
            viewer.height = 1;
        }

        filterBar?.replaceChildren();
        pageStrip?.replaceChildren();
        updatePageLabels();
        updateActions();

        setUploadStatus('', 'info');
        setScanStatus('', 'info');
        setExportStatus('', 'info');
    };

    const deleteSelected = () => {
        const page = selectedPage();
        const index = selectedIndex();

        if (!page || state.busy) {
            return;
        }

        if (state.mode === 'single' || state.pages.length <= 1) {
            if (!window.confirm('Hapus hasil scan ini?')) {
                return;
            }

            resetPages();
            showUploadPanel();
            updateModeUI();
            setUploadStatus('Hasil scan dihapus. Pilih gambar baru.', 'info');
            return;
        }

        if (!window.confirm(`Hapus halaman ${index + 1}?`)) {
            return;
        }

        releasePageResources(page);
        state.pages.splice(index, 1);
        state.selectedId = null;

        const nextPage = state.pages[Math.min(index, state.pages.length - 1)];

        if (nextPage) {
            selectPage(nextPage.id);
        }

        updateActions();
        setScanStatus(`Halaman ${index + 1} dihapus.`, 'warning');
    };

    const addPages = () => {
        if (state.busy) {
            return;
        }

        if (state.mode === 'single') {
            if (state.pages.length && !window.confirm('Ganti gambar yang sudah ada?')) {
                return;
            }

            resetPages();
            showUploadPanel();
            updateModeUI();
            input?.click();

            return;
        }

        input?.click();
    };

    const resetAll = () => {
        if (state.busy) {
            return;
        }

        if (state.pages.length && !window.confirm('Hapus semua hasil scan?')) {
            return;
        }

        resetPages();
        state.mode = null;
        showModePicker();
        setUploadStatus('', 'info');
    };

    const changeMode = () => {
        if (state.busy) {
            return;
        }

        if (state.pages.length && !window.confirm('Ganti mode akan menghapus hasil scan. Lanjutkan?')) {
            return;
        }

        resetPages();
        state.mode = null;
        showModePicker();
    };

    const pdfOptions = () => ({
        paper: paperSize?.value || 'a4',
        margin: Number(marginSize?.value || 0),
        quality: quality?.value || 'high',
        orientation: orientation?.value || 'auto',
    });

    const pdfFilename = () => {
        const now = new Date();
        const pad = (value) => String(value).padStart(2, '0');
        const stamp = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}-${pad(now.getHours())}${pad(now.getMinutes())}`;

        return sanitizeFilename(`scanner-${stamp}.pdf`, 'scanner.pdf');
    };

    const getExportBlob = async (page, qualityValue) => {
        const isSelected = state.selectedId === page.id;
        let canvas = null;

        if (
            isSelected
            && page.canvas
            && page.canvasFilter === page.filter
            && page.canvasRotation === page.rotation
        ) {
            canvas = page.canvas;
        } else {
            const rotated = await buildRotatedCanvas(page);
            canvas = await applyScanFilter(rotated, page.filter);

            if (canvas !== rotated) {
                rotated.width = 0;
                rotated.height = 0;
            }
        }

        const width = canvas.width;
        const height = canvas.height;
        const type = qualityValue === 'lossless' ? 'image/png' : 'image/jpeg';
        const jpegQuality = qualityValue === 'small' ? 0.8 : 0.92;
        const blob = await canvasToBlob(canvas, type, qualityValue === 'lossless' ? undefined : jpegQuality);

        if (!isSelected) {
            if (canvas && canvas !== page.rotatedCanvas) {
                canvas.width = 0;
                canvas.height = 0;
            }

            releasePageResources(page);
        }

        return { blob, width, height };
    };

    const handleExport = async (print) => {
        if (!state.pages.length || state.busy) {
            return;
        }

        const printWindow = print ? window.open('', '_blank') : null;

        setBusy(true);
        setExportStatus('Menyiapkan PDF...', 'info');

        try {
            const blob = await buildPdf(state.pages, pdfOptions(), {
                getBlob: (page, qualityValue) => getExportBlob(page, qualityValue),
                onProgress: (done, total) => {
                    setExportStatus(`Menyusun halaman ${done} dari ${total}...`, 'info');
                },
            });

            if (print) {
                if (printWindow) {
                    const url = URL.createObjectURL(blob);
                    printWindow.location.href = url;
                    window.setTimeout(() => URL.revokeObjectURL(url), 60000);
                    setExportStatus('PDF dibuka di tab baru. Tekan Ctrl/Cmd+P untuk mencetak.', 'success');
                } else {
                    downloadBlob(blob, pdfFilename());
                    setExportStatus('Popup diblokir. PDF diunduh; buka lalu tekan Ctrl/Cmd+P.', 'warning');
                }
            } else {
                downloadBlob(blob, pdfFilename());
                setExportStatus(`PDF siap (${formatBytes(blob.size)}).`, 'success');
            }
        } catch (error) {
            console.error(error);
            printWindow?.close();
            setExportStatus(error.message || 'Gagal membuat PDF.', 'error');
        } finally {
            setBusy(false);
        }
    };

    const openZoom = async () => {
        const page = selectedPage();

        if (state.busy || !page?.canvas) {
            return;
        }

        try {
            const blob = await canvasToBlob(page.canvas, 'image/jpeg', 0.9);

            if (zoomObjectUrl) {
                URL.revokeObjectURL(zoomObjectUrl);
            }

            zoomObjectUrl = URL.createObjectURL(blob);

            if (zoomImage) {
                zoomImage.src = zoomObjectUrl;
            }

            zoomModal?.classList.remove('hidden');
            zoomClose?.focus();
        } catch (error) {
            console.error(error);
            setScanStatus('Gagal membuka pratinjau.', 'error');
        }
    };

    const closeZoom = () => {
        zoomModal?.classList.add('hidden');

        if (zoomObjectUrl) {
            URL.revokeObjectURL(zoomObjectUrl);
            zoomObjectUrl = null;
        }

        if (zoomImage) {
            zoomImage.removeAttribute('src');
        }
    };

    modeSingle?.addEventListener('click', () => selectMode('single'));
    modeBatch?.addEventListener('click', () => selectMode('batch'));
    changeModeButton?.addEventListener('click', changeMode);

    bindDropzone(dropzone, input, handleFiles);

    cameraButton?.addEventListener('click', () => cameraInput?.click());
    cameraInput?.addEventListener('change', () => {
        if (cameraInput.files?.length) {
            handleFiles([...cameraInput.files]);
        }

        cameraInput.value = '';
    });

    applyAll?.addEventListener('click', applyFilterToAll);
    rotateLeft?.addEventListener('click', () => rotateSelected(-90));
    rotateRight?.addEventListener('click', () => rotateSelected(90));
    moveLeft?.addEventListener('click', () => moveSelected(-1));
    moveRight?.addEventListener('click', () => moveSelected(1));
    deletePage?.addEventListener('click', deleteSelected);
    addPagesButton?.addEventListener('click', addPages);
    addPagesCardButton?.addEventListener('click', addPages);
    resetButton?.addEventListener('click', resetAll);
    downloadPdf?.addEventListener('click', () => handleExport(false));
    printPdf?.addEventListener('click', () => handleExport(true));
    zoomButton?.addEventListener('click', openZoom);
    viewer?.addEventListener('click', openZoom);
    viewer?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openZoom();
        }
    });
    zoomClose?.addEventListener('click', closeZoom);
    zoomModal?.addEventListener('click', (event) => {
        if (event.target === zoomModal) {
            closeZoom();
        }
    });
    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && zoomModal && !zoomModal.classList.contains('hidden')) {
            closeZoom();
        }
    });

    updateActions();
    updateModeUI();
    showModePicker();
}
