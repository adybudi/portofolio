import { PDFDocument } from 'pdf-lib';

export const PDF_PAPER_SIZES = {
    a4: [595.28, 841.89],
    letter: [612, 792],
    legal: [612, 1008],
};

/**
 * Build a PDF from scan pages.
 *
 * @param {Array} pages
 * @param {{paper: string, margin: number, quality: string, orientation: string}} options
 * @param {{getBlob: (page: any, quality: string) => Promise<{blob: Blob, width: number, height: number}>, onProgress?: (done: number, total: number) => void}} handlers
 * @returns {Promise<Blob>}
 */
export async function buildPdf(pages, options, { getBlob, onProgress } = {}) {
    const pdf = await PDFDocument.create();
    const [baseWidth, baseHeight] = PDF_PAPER_SIZES[options?.paper] || PDF_PAPER_SIZES.a4;
    const marginPoints = ((Number(options?.margin) || 0) / 25.4) * 72;

    for (let index = 0; index < pages.length; index += 1) {
        const page = pages[index];
        const { blob, width, height } = await getBlob(page, options?.quality || 'high');

        const landscape = options?.orientation === 'landscape'
            || (options?.orientation === 'auto' && width > height);
        const pageWidth = landscape ? baseHeight : baseWidth;
        const pageHeight = landscape ? baseWidth : baseHeight;
        const availableWidth = Math.max(1, pageWidth - marginPoints * 2);
        const availableHeight = Math.max(1, pageHeight - marginPoints * 2);
        const scale = Math.min(availableWidth / width, availableHeight / height);
        const drawWidth = width * scale;
        const drawHeight = height * scale;
        const x = (pageWidth - drawWidth) / 2;
        const y = (pageHeight - drawHeight) / 2;

        const bytes = new Uint8Array(await blob.arrayBuffer());
        const image = blob.type === 'image/png'
            ? await pdf.embedPng(bytes)
            : await pdf.embedJpg(bytes);

        const pdfPage = pdf.addPage([pageWidth, pageHeight]);
        pdfPage.drawImage(image, { x, y, width: drawWidth, height: drawHeight });

        onProgress?.(index + 1, pages.length);
    }

    const bytes = await pdf.save({ useObjectStreams: true });

    return new Blob([bytes], { type: 'application/pdf' });
}
