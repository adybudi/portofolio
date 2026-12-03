const root = document.querySelector('[data-tool]');
const tool = root?.dataset.tool;

if (tool === 'merge-pdf') {
    import('./merge_pdf.js').then((module) => module.init());
} else if (tool === 'image-converter') {
    import('./image_converter.js').then((module) => module.init());
} else if (tool === 'exif-cleaner') {
    import('./exif_cleaner.js').then((module) => module.init());
} else if (tool === 'pdf-watermark') {
    import('./pdf_watermark.js').then((module) => module.init());
} else if (tool === 'heic-to-jpg') {
    import('./heic_to_jpg.js').then((module) => module.init());
} else if (tool === 'pdf-split-organize') {
    import('./pdf_split_organize.js').then((module) => module.init());
} else if (tool === 'pdf-to-jpg') {
    import('./pdf_to_jpg.js').then((module) => module.init());
} else if (tool === 'image-to-pdf') {
    import('./image_to_pdf.js').then((module) => module.init());
} else if (tool === 'compress-image') {
    import('./compress_image.js').then((module) => module.init());
} else if (tool === 'set-image-on-docx') {
    import('./set_image_on_docx.js').then((module) => module.init());
} else if (tool === 'scanner') {
    import('./scanner.js').then((module) => module.init());
} else if (tool === 'pas-foto') {
    import('./pas_foto.js').then((module) => module.init());
} else if (tool === 'qr-code') {
    import('./qr_code.js').then((module) => module.init());
}
