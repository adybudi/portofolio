import QRCode from 'qrcode';
import jsQR from 'jsqr';
import { bindDropzone, downloadBlob, formatBytes, setStatus } from './shared.js';

const MAX_TEXT = 2000;
const MAX_RESULT = 4000;
const MAX_SCAN_BYTES = 10 * 1024 * 1024;
const SCAN_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

export function init() {
    const root = document.querySelector('[data-tool="qr-code"]');

    if (!root) {
        return;
    }

    const $ = (selector) => root.querySelector(selector);

    const generateTab = $('#qr-tab-generate');
    const readTab = $('#qr-tab-read');
    const generatePanel = $('#qr-panel-generate');
    const readPanel = $('#qr-panel-read');

    const textInput = $('#qr-text');
    const countLabel = $('#qr-count');
    const sizeSelect = $('#qr-size');
    const eccSelect = $('#qr-ecc');
    const marginSelect = $('#qr-margin');
    const fgInput = $('#qr-fg');
    const bgInput = $('#qr-bg');
    const resetButton = $('#qr-reset');
    const canvas = $('#qr-canvas');
    const placeholder = $('#qr-placeholder');
    const downloadPng = $('#qr-download-png');
    const downloadSvg = $('#qr-download-svg');
    const status = $('#qr-status');

    const scanDropzone = $('#qr-scan-dropzone');
    const scanInput = $('#qr-scan-input');
    const scanPreviewWrap = $('#qr-scan-preview-wrap');
    const scanPreview = $('#qr-scan-preview');
    const scanStatus = $('#qr-scan-status');
    const result = $('#qr-result');
    const resultType = $('#qr-result-type');
    const resultHost = $('#qr-result-host');
    const resultText = $('#qr-result-text');
    const copyButton = $('#qr-copy');
    const openLinkButton = $('#qr-open-link');
    const scanReset = $('#qr-scan-reset');

    const state = {
        tab: 'generate',
        lastQrText: '',
        lastQrOptions: null,
        generating: false,
        renderToken: 0,
        renderTimer: 0,
        scanUrl: null,
        scanText: '',
        openUrl: null,
        scanToken: 0,
        scanBusy: false,
    };

    const setQrStatus = (message, value = 'info') => setStatus(status, message, value);
    const setScanStatus = (message, value = 'info') => setStatus(scanStatus, message, value);

    const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

    const hexToRgb = (hex) => {
        const normalized = String(hex || '').replace('#', '');

        if (!/^[0-9a-f]{6}$/i.test(normalized)) {
            return null;
        }

        return {
            r: parseInt(normalized.slice(0, 2), 16),
            g: parseInt(normalized.slice(2, 4), 16),
            b: parseInt(normalized.slice(4, 6), 16),
        };
    };

    const relativeLuminance = ({ r, g, b }) => {
        const channel = (value) => {
            const v = value / 255;

            return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
    };

    const contrastRatio = (foreground, background) => {
        const fg = hexToRgb(foreground);
        const bg = hexToRgb(background);

        if (!fg || !bg) {
            return 21;
        }

        const l1 = relativeLuminance(fg);
        const l2 = relativeLuminance(bg);
        const lighter = Math.max(l1, l2);
        const darker = Math.min(l1, l2);

        return (lighter + 0.05) / (darker + 0.05);
    };

    const updateCount = () => {
        if (countLabel) {
            countLabel.textContent = `${textInput?.value.length || 0} / ${MAX_TEXT}`;
        }
    };

    const updateGeneratorActions = () => {
        const ready = Boolean(state.lastQrText) && !state.generating;

        [downloadPng, downloadSvg].forEach((button) => {
            if (button) {
                button.disabled = !ready;
            }
        });
    };

    const currentOptions = () => {
        const size = clamp(Number(sizeSelect?.value) || 512, 128, 2048);
        const ecc = ['L', 'M', 'Q', 'H'].includes(eccSelect?.value) ? eccSelect.value : 'M';
        const margin = clamp(Number(marginSelect?.value) || 0, 0, 10);
        const fg = fgInput?.value || '#000000';
        const bg = bgInput?.value || '#ffffff';

        return { size, ecc, margin, fg, bg };
    };

    const showCanvas = (visible) => {
        canvas?.classList.toggle('hidden', !visible);
        placeholder?.classList.toggle('hidden', visible);
    };

    const clearCanvas = () => {
        if (canvas) {
            canvas.width = 1;
            canvas.height = 1;
        }

        showCanvas(false);
        state.lastQrText = '';
        state.lastQrOptions = null;
        updateGeneratorActions();
    };

    const renderQr = async () => {
        const text = textInput?.value || '';
        updateCount();

        if (!text.trim()) {
            clearCanvas();
            setQrStatus('', 'info');
            return;
        }

        if (text.length > MAX_TEXT) {
            clearCanvas();
            setQrStatus(`Teks terlalu panjang. Maksimal ${MAX_TEXT} karakter.`, 'error');
            return;
        }

        const options = currentOptions();
        const contrast = contrastRatio(options.fg, options.bg);
        const warnings = [];

        if (contrast < 3) {
            warnings.push('Kontras warna QR rendah, mungkin sulit dipindai.');
        }

        if (options.margin < 2) {
            warnings.push('Margin kurang dari 2 modul; gunakan minimal 2 agar lebih mudah dipindai.');
        }

        const token = ++state.renderToken;
        state.generating = true;
        updateGeneratorActions();

        try {
            await QRCode.toCanvas(canvas, text, {
                width: options.size,
                margin: options.margin,
                errorCorrectionLevel: options.ecc,
                color: {
                    dark: options.fg,
                    light: options.bg,
                },
            });

            if (token !== state.renderToken) {
                return;
            }

            state.lastQrText = text;
            state.lastQrOptions = options;
            showCanvas(true);
            setQrStatus(warnings.join(' '), warnings.length ? 'warning' : 'info');
        } catch (error) {
            console.error(error);

            if (token !== state.renderToken) {
                return;
            }

            clearCanvas();
            setQrStatus(
                error?.message?.includes('too big')
                    ? 'Teks terlalu panjang untuk level error correction ini. Kurangi teks atau pilih level L/M.'
                    : 'Gagal membuat QR code. Coba teks yang lebih pendek.',
                'error'
            );
        } finally {
            if (token === state.renderToken) {
                state.generating = false;
                updateGeneratorActions();
            }
        }
    };

    const scheduleRender = () => {
        window.clearTimeout(state.renderTimer);
        state.renderTimer = window.setTimeout(renderQr, 150);
    };

    const invalidateAndRender = () => {
        state.lastQrText = '';
        state.lastQrOptions = null;
        updateGeneratorActions();
        scheduleRender();
    };

    const setTab = (tab) => {
        state.tab = tab;
        const generateActive = tab === 'generate';

        generateTab?.setAttribute('aria-selected', String(generateActive));
        readTab?.setAttribute('aria-selected', String(!generateActive));
        generatePanel?.classList.toggle('hidden', !generateActive);
        readPanel?.classList.toggle('hidden', generateActive);

        if (generateActive) {
            renderQr();
        }
    };

    const downloadPngFile = () => {
        if (!canvas || !state.lastQrText) {
            return;
        }

        canvas.toBlob((blob) => {
            if (!blob) {
                setQrStatus('Gagal membuat PNG.', 'error');
                return;
            }

            downloadBlob(blob, 'qr-code.png');
            setQrStatus('PNG diunduh.', 'success');
        }, 'image/png');
    };

    const downloadSvgFile = async () => {
        if (!state.lastQrText || !state.lastQrOptions) {
            return;
        }

        try {
            const svg = await QRCode.toString(state.lastQrText, {
                type: 'svg',
                width: state.lastQrOptions.size,
                margin: state.lastQrOptions.margin,
                errorCorrectionLevel: state.lastQrOptions.ecc,
                color: {
                    dark: state.lastQrOptions.fg,
                    light: state.lastQrOptions.bg,
                },
            });

            downloadBlob(new Blob([svg], { type: 'image/svg+xml' }), 'qr-code.svg');
            setQrStatus('SVG diunduh.', 'success');
        } catch (error) {
            console.error(error);
            setQrStatus('Gagal membuat SVG.', 'error');
        }
    };

    const resetGenerator = () => {
        if (textInput) {
            textInput.value = '';
        }

        if (sizeSelect) {
            sizeSelect.value = '512';
        }

        if (eccSelect) {
            eccSelect.value = 'M';
        }

        if (marginSelect) {
            marginSelect.value = '2';
        }

        if (fgInput) {
            fgInput.value = '#000000';
        }

        if (bgInput) {
            bgInput.value = '#ffffff';
        }

        state.renderToken += 1;
        state.generating = false;
        clearCanvas();
        updateCount();
        setQrStatus('', 'info');
    };

    const loadImage = (url) => new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('Gambar tidak dapat dibaca.'));
        image.src = url;
    });

    const decodeImage = (image) => {
        const width = image.naturalWidth || image.width;
        const height = image.naturalHeight || image.height;
        const maxSide = Math.max(width, height);
        const targets = new Set([
            Math.min(maxSide, 2400),
            Math.min(maxSide, 1600),
            Math.min(maxSide, 1000),
        ]);

        if (maxSide < 500) {
            targets.add(Math.min(1400, maxSide * 2));
        }

        for (const target of targets) {
            const scale = target / maxSide;
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(width * scale));
            canvas.height = Math.max(1, Math.round(height * scale));

            const context = canvas.getContext('2d', { willReadFrequently: true });

            if (!context) {
                canvas.width = 0;
                canvas.height = 0;
                continue;
            }

            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';
            context.drawImage(image, 0, 0, canvas.width, canvas.height);

            const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
            const decoded = jsQR(imageData.data, canvas.width, canvas.height, {
                inversionAttempts: 'attemptBoth',
            });

            canvas.width = 0;
            canvas.height = 0;

            if (decoded?.data) {
                return decoded.data;
            }
        }

        return null;
    };

    const showScanResult = (text) => {
        state.scanText = text;

        const truncated = text.length > MAX_RESULT;
        const display = truncated ? `${text.slice(0, MAX_RESULT)}\n… (dipotong)` : text;

        if (resultText) {
            resultText.textContent = display;
        }

        let parsed = null;

        try {
            parsed = new URL(text);
        } catch (error) {
            parsed = null;
        }

        const isHttp = parsed && ['http:', 'https:'].includes(parsed.protocol);
        state.openUrl = isHttp ? parsed.href : null;

        if (openLinkButton) {
            openLinkButton.classList.toggle('hidden', !isHttp);
            openLinkButton.textContent = isHttp ? `Buka ${parsed.hostname}` : 'Buka Link';
        }

        if (resultHost) {
            resultHost.classList.toggle('hidden', !isHttp);
            resultHost.textContent = isHttp ? `Domain: ${parsed.hostname}` : '';
        }

        if (resultType) {
            resultType.textContent = isHttp
                ? 'URL'
                : parsed
                    ? `Teks (skema ${parsed.protocol} tidak dibuka)`
                    : 'Teks';
        }

        result?.classList.remove('hidden');

        if (truncated) {
            setScanStatus(`QR terdeteksi, tetapi hasil lebih dari ${MAX_RESULT} karakter dan ditampilkan sebagian.`, 'warning');
        } else {
            setScanStatus(isHttp ? `QR terdeteksi. Domain: ${parsed.hostname}.` : 'QR terdeteksi.', 'success');
        }
    };

    const resetScan = () => {
        state.scanToken += 1;
        state.scanBusy = false;

        if (state.scanUrl) {
            URL.revokeObjectURL(state.scanUrl);
            state.scanUrl = null;
        }

        state.scanText = '';
        state.openUrl = null;

        scanPreview?.removeAttribute('src');
        scanPreviewWrap?.classList.add('hidden');
        result?.classList.add('hidden');
        resultText && (resultText.textContent = '');
        resultHost && (resultHost.textContent = '');
        resultHost?.classList.add('hidden');
        openLinkButton?.classList.add('hidden');

        if (resultType) {
            resultType.textContent = '';
        }

        if (scanInput) {
            scanInput.value = '';
        }

        setScanStatus('', 'info');
    };

    const handleScanFile = async (file) => {
        if (!file || state.scanBusy) {
            return;
        }

        if (!SCAN_TYPES.includes(file.type)) {
            setScanStatus('File harus berupa gambar PNG, JPG, atau WebP.', 'error');
            return;
        }

        if (file.size > MAX_SCAN_BYTES) {
            setScanStatus('Ukuran gambar maksimal 10 MB.', 'error');
            return;
        }

        const token = ++state.scanToken;
        state.scanBusy = true;

        if (state.scanUrl) {
            URL.revokeObjectURL(state.scanUrl);
        }

        state.scanUrl = URL.createObjectURL(file);
        result?.classList.add('hidden');
        openLinkButton?.classList.add('hidden');
        scanPreview && (scanPreview.src = state.scanUrl);
        scanPreviewWrap?.classList.remove('hidden');
        setScanStatus(`Membaca QR dari ${file.name} (${formatBytes(file.size)})...`, 'info');

        try {
            const image = await loadImage(state.scanUrl);

            if (token !== state.scanToken) {
                return;
            }

            const decoded = decodeImage(image);

            if (token !== state.scanToken) {
                return;
            }

            if (decoded) {
                showScanResult(decoded);
            } else {
                result?.classList.add('hidden');
                setScanStatus('QR tidak terdeteksi. Coba gambar yang lebih jelas, lebih besar, atau lebih kontras.', 'error');
            }
        } catch (error) {
            console.error(error);

            if (token === state.scanToken) {
                setScanStatus(error.message || 'Gagal membaca gambar.', 'error');
            }
        } finally {
            if (token === state.scanToken) {
                state.scanBusy = false;
            }
        }
    };

    const copyResult = async () => {
        if (!state.scanText) {
            return;
        }

        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(state.scanText);
            } else {
                const area = document.createElement('textarea');
                area.value = state.scanText;
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                area.remove();
            }

            setScanStatus('Teks disalin.', 'success');
        } catch (error) {
            console.error(error);
            setScanStatus('Gagal menyalin teks. Pilih teks di kotak hasil lalu copy manual.', 'error');
        }
    };

    const openResultLink = () => {
        if (!state.openUrl) {
            return;
        }

        let host = state.openUrl;

        try {
            host = new URL(state.openUrl).hostname;
        } catch (error) {
            host = state.openUrl;
        }

        if (!window.confirm(`Buka link ini?\n\n${host}\n${state.openUrl}`)) {
            return;
        }

        window.open(state.openUrl, '_blank', 'noopener,noreferrer');
    };

    generateTab?.addEventListener('click', () => setTab('generate'));
    readTab?.addEventListener('click', () => setTab('read'));

    textInput?.addEventListener('input', () => {
        updateCount();
        invalidateAndRender();
    });

    [sizeSelect, eccSelect, marginSelect, fgInput, bgInput].forEach((element) => {
        element?.addEventListener('input', invalidateAndRender);
        element?.addEventListener('change', invalidateAndRender);
    });

    resetButton?.addEventListener('click', resetGenerator);
    downloadPng?.addEventListener('click', downloadPngFile);
    downloadSvg?.addEventListener('click', downloadSvgFile);

    bindDropzone(scanDropzone, scanInput, (files) => handleScanFile(files[0]));

    copyButton?.addEventListener('click', copyResult);
    openLinkButton?.addEventListener('click', openResultLink);
    scanReset?.addEventListener('click', resetScan);

    updateCount();
    updateGeneratorActions();
    showCanvas(false);
    setTab('generate');
}
