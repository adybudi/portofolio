export const SCAN_FILTERS = [
    { id: 'original', label: 'Original' },
    { id: 'auto', label: 'Auto' },
    { id: 'lighten', label: 'Lighten' },
    { id: 'magic', label: 'Magic Color' },
    { id: 'grayscale', label: 'Grayscale' },
    { id: 'bw', label: 'B&W' },
    { id: 'enhance', label: 'Enhance' },
    { id: 'noshadow', label: 'No Shadow' },
];

const BG_WIDTH = 320;
const BG_BLUR_PX = 6;

function createCanvas(width, height) {
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(width));
    canvas.height = Math.max(1, Math.round(height));

    return canvas;
}

function getContext(canvas, readFrequently = false) {
    return canvas.getContext('2d', readFrequently ? { willReadFrequently: true } : undefined);
}

function clamp(value, min = 0, max = 255) {
    return value < min ? min : value > max ? max : value;
}

function luminance(red, green, blue) {
    return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

function yieldToMain() {
    return new Promise((resolve) => {
        window.setTimeout(resolve, 0);
    });
}

export function buildSmallCanvas(source, maxDimension = 96) {
    const width = source.width || 1;
    const height = source.height || 1;
    const scale = Math.min(1, maxDimension / Math.max(width, height));
    const canvas = createCanvas(width * scale, height * scale);
    const context = getContext(canvas);

    if (!context) {
        return canvas;
    }

    context.imageSmoothingEnabled = true;
    context.imageSmoothingQuality = 'high';
    context.drawImage(source, 0, 0, canvas.width, canvas.height);

    return canvas;
}

function applyCssFilter(source, filter) {
    const canvas = createCanvas(source.width, source.height);
    const context = getContext(canvas);

    if (!context) {
        return canvas;
    }

    context.imageSmoothingEnabled = true;
    context.imageSmoothingQuality = 'high';
    context.filter = filter;
    context.drawImage(source, 0, 0);

    return canvas;
}

/**
 * Flatten uneven lighting / paper shadows by estimating the background with a
 * blurred downscale and dividing the source by it (flat-field correction).
 */
async function enhanceBackground(source, { strength = 0.6, grayscale = false } = {}) {
    const width = source.width || 1;
    const height = source.height || 1;
    const smallWidth = Math.max(24, Math.min(BG_WIDTH, width));
    const smallHeight = Math.max(1, Math.round((smallWidth / width) * height));
    const small = createCanvas(smallWidth, smallHeight);
    const smallContext = getContext(small);

    if (!smallContext) {
        return source;
    }

    smallContext.filter = `blur(${BG_BLUR_PX}px)`;
    smallContext.drawImage(source, 0, 0, smallWidth, smallHeight);

    const background = createCanvas(width, height);
    const backgroundContext = getContext(background);

    if (!backgroundContext) {
        return source;
    }

    backgroundContext.imageSmoothingEnabled = true;
    backgroundContext.imageSmoothingQuality = 'high';
    backgroundContext.drawImage(small, 0, 0, width, height);

    const sourceContext = getContext(source, true);

    if (!sourceContext) {
        return source;
    }

    const outputCanvas = createCanvas(width, height);
    const outputContext = getContext(outputCanvas, true);

    if (!outputContext) {
        return source;
    }

    const sourceData = sourceContext.getImageData(0, 0, width, height);
    const backgroundData = backgroundContext.getImageData(0, 0, width, height);
    const output = outputContext.createImageData(width, height);
    const src = sourceData.data;
    const bg = backgroundData.data;
    const out = output.data;
    const blend = Math.min(1, Math.max(0, strength));

    for (let y = 0; y < height; y += 1) {
        for (let x = 0; x < width; x += 1) {
            const index = (y * width + x) * 4;
            const backgroundRed = Math.max(12, bg[index]);
            const backgroundGreen = Math.max(12, bg[index + 1]);
            const backgroundBlue = Math.max(12, bg[index + 2]);

            let correctedRed = clamp((src[index] / backgroundRed) * 235);
            let correctedGreen = clamp((src[index + 1] / backgroundGreen) * 235);
            let correctedBlue = clamp((src[index + 2] / backgroundBlue) * 235);

            if (grayscale) {
                const gray = luminance(correctedRed, correctedGreen, correctedBlue);
                correctedRed = gray;
                correctedGreen = gray;
                correctedBlue = gray;
            }

            out[index] = clamp(src[index] * (1 - blend) + correctedRed * blend);
            out[index + 1] = clamp(src[index + 1] * (1 - blend) + correctedGreen * blend);
            out[index + 2] = clamp(src[index + 2] * (1 - blend) + correctedBlue * blend);
            out[index + 3] = 255;
        }

        if ((y & 127) === 0) {
            await yieldToMain();
        }
    }

    outputContext.putImageData(output, 0, 0);

    return outputCanvas;
}

async function thresholdBlackAndWhite(source) {
    const width = source.width || 1;
    const height = source.height || 1;
    const context = getContext(source, true);

    if (!context) {
        return source;
    }

    const imageData = context.getImageData(0, 0, width, height);
    const data = imageData.data;
    const histogram = new Uint32Array(256);
    let total = 0;

    for (let index = 0; index < data.length; index += 4) {
        const gray = Math.round(luminance(data[index], data[index + 1], data[index + 2]));
        histogram[gray] += 1;
        total += 1;
    }

    let sum = 0;

    for (let value = 0; value < 256; value += 1) {
        sum += value * histogram[value];
    }

    let sumBackground = 0;
    let weightBackground = 0;
    let maxVariance = 0;
    let threshold = 127;

    for (let value = 0; value < 256; value += 1) {
        weightBackground += histogram[value];

        if (weightBackground === 0) {
            continue;
        }

        const weightForeground = total - weightBackground;

        if (weightForeground === 0) {
            break;
        }

        sumBackground += value * histogram[value];
        const meanBackground = sumBackground / weightBackground;
        const meanForeground = (sum - sumBackground) / weightForeground;
        const variance = weightBackground * weightForeground * (meanBackground - meanForeground) ** 2;

        if (variance > maxVariance) {
            maxVariance = variance;
            threshold = value;
        }
    }

    for (let index = 0; index < data.length; index += 4) {
        const gray = luminance(data[index], data[index + 1], data[index + 2]);
        const value = gray > threshold ? 255 : 0;
        data[index] = value;
        data[index + 1] = value;
        data[index + 2] = value;
        data[index + 3] = 255;
    }

    context.putImageData(imageData, 0, 0);

    return source;
}

async function sharpen(source) {
    const width = source.width || 1;
    const height = source.height || 1;
    const context = getContext(source, true);

    if (!context) {
        return source;
    }

    const imageData = context.getImageData(0, 0, width, height);
    const src = imageData.data;
    const output = context.createImageData(width, height);
    const out = output.data;
    const kernel = [0, -1, 0, -1, 5, -1, 0, -1, 0];

    for (let y = 0; y < height; y += 1) {
        const top = Math.max(0, y - 1) * width;
        const mid = y * width;
        const bottom = Math.min(height - 1, y + 1) * width;

        for (let x = 0; x < width; x += 1) {
            const left = Math.max(0, x - 1);
            const right = Math.min(width - 1, x + 1);

            for (let channel = 0; channel < 3; channel += 1) {
                const value =
                    src[(top + x) * 4 + channel] * kernel[1] +
                    src[(top + left) * 4 + channel] * kernel[0] +
                    src[(top + right) * 4 + channel] * kernel[2] +
                    src[(mid + left) * 4 + channel] * kernel[3] +
                    src[(mid + x) * 4 + channel] * kernel[4] +
                    src[(mid + right) * 4 + channel] * kernel[5] +
                    src[(bottom + left) * 4 + channel] * kernel[6] +
                    src[(bottom + x) * 4 + channel] * kernel[7] +
                    src[(bottom + right) * 4 + channel] * kernel[8];

                out[(y * width + x) * 4 + channel] = clamp(value);
            }

            out[(y * width + x) * 4 + 3] = 255;
        }

        if ((y & 95) === 0) {
            await yieldToMain();
        }
    }

    context.putImageData(output, 0, 0);

    return source;
}

export async function applyScanFilter(source, filterId) {
    switch (filterId) {
        case 'auto': {
            const normalized = await enhanceBackground(source, { strength: 0.55 });
            return applyCssFilter(normalized, 'brightness(1.06) contrast(1.12)');
        }
        case 'lighten': {
            const normalized = await enhanceBackground(source, { strength: 0.35 });
            return applyCssFilter(normalized, 'brightness(1.16) contrast(1.04)');
        }
        case 'magic': {
            const normalized = await enhanceBackground(source, { strength: 0.45 });
            return applyCssFilter(normalized, 'saturate(1.35) contrast(1.1) brightness(1.03)');
        }
        case 'grayscale':
            return applyCssFilter(source, 'grayscale(1) contrast(1.08) brightness(1.03)');
        case 'bw': {
            const grayscale = applyCssFilter(source, 'grayscale(1) contrast(1.15) brightness(1.03)');
            return thresholdBlackAndWhite(grayscale);
        }
        case 'enhance': {
            const normalized = await enhanceBackground(source, { strength: 0.5 });
            const sharpened = await sharpen(normalized);
            return applyCssFilter(sharpened, 'contrast(1.08) brightness(1.02)');
        }
        case 'noshadow': {
            const normalized = await enhanceBackground(source, { strength: 1, grayscale: true });
            return applyCssFilter(normalized, 'contrast(1.14) brightness(1.02)');
        }
        case 'original':
        default:
            return source;
    }
}
