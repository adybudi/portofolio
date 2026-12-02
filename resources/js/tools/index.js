const root = document.querySelector('[data-tool]');
const tool = root?.dataset.tool;

if (tool === 'merge-pdf') {
    import('./merge_pdf.js').then((module) => module.init());
} else if (tool === 'compress-image') {
    import('./compress_image.js').then((module) => module.init());
} else if (tool === 'set-image-on-docx') {
    import('./set_image_on_docx.js').then((module) => module.init());
} else if (tool === 'scanner') {
    import('./scanner.js').then((module) => module.init());
}
