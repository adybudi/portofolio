<x-layouts.app-public :settings="$settings">
    @push('scripts')
        @vite('resources/js/tools/index.js')
    @endpush

    @push('head')
        <style>
            #sid-preview {
                overflow-x: hidden;
            }
            #sid-preview .sid-pdf-pages {
                background: #e8edf3;
                padding: 16px;
                border-radius: 8px;
                overflow-x: hidden;
            }
            #sid-preview .sid-browser-pages .docx-wrapper {
                padding: 16px;
                background: #e8edf3;
                display: block;
            }
            #sid-preview .sid-page-frame {
                width: 100%;
                display: block;
                overflow: hidden;
                margin: 0 auto 20px;
            }
            #sid-preview .sid-page {
                position: relative;
                flex-shrink: 0;
                margin: 0 auto;
                background: #ffffff;
                box-shadow: 0 4px 18px rgba(15, 23, 42, .18);
                transform-origin: top left;
            }
            #sid-preview .sid-pdf-canvas {
                display: block;
                width: 100%;
                height: 100%;
                pointer-events: none;
            }
            #sid-preview .sid-page > *:not(.sid-overlay) {
                pointer-events: none;
            }
            .sid-overlay {
                position: absolute;
                z-index: 30;
                cursor: move;
                touch-action: none;
                border: 1px dashed rgba(0, 150, 199, .85);
                background: rgba(255, 255, 255, .01);
                user-select: none;
            }
            .sid-overlay img {
                width: 100%;
                height: 100%;
                object-fit: contain;
                display: block;
                pointer-events: none;
            }
            .sid-overlay-toolbar {
                position: absolute;
                top: 4px;
                right: 4px;
                display: flex;
                gap: 4px;
                z-index: 4;
            }
            .sid-overlay-toolbar button {
                width: 22px;
                height: 22px;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #fff;
                color: #dc2626;
                border: 1px solid #e2e8f0;
                font-size: 12px;
                line-height: 1;
                cursor: pointer;
            }
            .sid-resize {
                position: absolute;
                right: -5px;
                bottom: -5px;
                width: 12px;
                height: 12px;
                border: 2px solid #fff;
                background: #0096c7;
                cursor: nwse-resize;
                z-index: 5;
            }
            .sid-crop-host {
                max-height: 320px;
                background: #0b0f17;
                overflow: hidden;
            }
            .sid-crop-host img {
                display: block;
                max-width: 100%;
            }
            @media print {
                body > header,
                body > footer,
                body > div.fixed,
                .sid-print-hide {
                    display: none !important;
                }
                [data-tool="set-image-on-docx"] {
                    position: static !important;
                    padding: 0 !important;
                    margin: 0 !important;
                }
                [data-tool="set-image-on-docx"] > div {
                    max-width: none !important;
                    padding: 0 !important;
                    margin: 0 !important;
                }
                [data-tool="set-image-on-docx"] .grid,
                [data-tool="set-image-on-docx"] .xl\:col-span-8 {
                    display: block !important;
                }
                #sid-preview-wrap {
                    display: block !important;
                    padding: 0 !important;
                    margin: 0 !important;
                    border: 0 !important;
                    box-shadow: none !important;
                }
                #sid-preview {
                    position: static !important;
                    width: auto !important;
                    padding: 0 !important;
                    margin: 0 !important;
                    background: #fff !important;
                    overflow: visible !important;
                }
                #sid-preview .sid-pdf-pages {
                    padding: 0 !important;
                    background: #fff !important;
                    overflow: visible !important;
                }
                #sid-preview .sid-browser-pages .docx-wrapper {
                    padding: 0 !important;
                    margin: 0 !important;
                    background: #fff !important;
                    display: block !important;
                }
                #sid-preview .sid-page-frame {
                    width: auto !important;
                    height: auto !important;
                    overflow: visible !important;
                    margin: 0 !important;
                    break-after: page;
                    page-break-after: always;
                    break-inside: avoid;
                    page-break-inside: avoid;
                }
                #sid-preview .sid-page-frame:last-of-type {
                    break-after: auto;
                    page-break-after: auto;
                }
                #sid-preview .sid-page {
                    margin: 0 auto !important;
                    box-shadow: none !important;
                    transform: none !important;
                    break-after: auto;
                    page-break-after: auto;
                }
                .sid-overlay {
                    border: none !important;
                    background: transparent !important;
                }
                .sid-overlay-toolbar, .sid-resize { display: none !important; }
                @page { margin: 0; }
            }
        </style>
    @endpush

    <div class="py-16 sm:py-24 relative" data-tool="set-image-on-docx">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-10 space-y-4 sid-print-hide">
                <a href="{{ route('tools.index') }}" class="inline-flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] hover:underline">
                    <span>&larr;</span>
                    <span>Semua Tools</span>
                </a>
                <div class="flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] dark:text-[#48cae4]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 6h16a1 1 0 011 1v10a1 1 0 01-1 1H4a1 1 0 01-1-1V7a1 1 0 011-1z"/></svg>
                    <span>PDF Tool</span>
                </div>
                <h1 class="font-display text-5xl sm:text-6xl font-extrabold text-heading uppercase tracking-tight leading-none">SET IMAGE ON PDF</h1>
                <div class="accent-line"></div>
                <p class="text-subtext text-sm leading-relaxed max-w-2xl">
                    Upload PDF untuk preview yang sudah final, lalu tempel gambar, tanda tangan, atau stempel. Crop, filter, geser, atur ukuran, lalu unduh PDF baru.
                </p>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                <div class="xl:col-span-8 space-y-4">
                    <div class="editorial-card p-5 sm:p-6 sid-print-hide">
                        <div id="sid-doc-dropzone"
                             role="button"
                             tabindex="0"
                             aria-label="Pilih dokumen PDF"
                             class="tool-dropzone group flex flex-col items-center justify-center gap-3 border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 px-6 py-10 text-center cursor-pointer transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                            <svg class="w-10 h-10 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6M9 8h6m-9 9V5a2 2 0 012-2h8l4 4v14a2 2 0 01-2 2H6a2 2 0 01-2-2z"/></svg>
                            <p class="text-sm font-bold uppercase tracking-wider text-heading">Tarik &amp; lepas PDF di sini</p>
                            <p class="text-[11px] text-subtext">atau klik untuk memilih file .pdf (maks 25 MB).</p>
                            <input id="sid-doc-input" type="file" accept=".pdf,application/pdf" class="sr-only">
                        </div>
                        <p id="sid-doc-status" role="status" aria-live="polite" class="mt-3 text-xs text-subtext"></p>
                    </div>

                    <div id="sid-convert-loader" class="editorial-card p-6 hidden" role="status" aria-live="polite">
                        <div class="flex items-center gap-4">
                            <svg class="h-8 w-8 animate-spin text-[#0096c7]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <div>
                                <p class="text-sm font-bold uppercase tracking-wider text-heading">Membaca PDF</p>
                                <p id="sid-convert-message" class="mt-1 text-[11px] text-subtext">Menyiapkan halaman PDF...</p>
                            </div>
                        </div>
                    </div>

                    <div id="sid-preview-wrap" class="editorial-card p-3 sm:p-5 hidden">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-3 sid-print-hide">
                            <div>
                                <p id="sid-preview-label" class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Preview PDF</p>
                                <p class="text-[11px] text-subtext">Drag gambar untuk memindahkan, tarik sudut kanan bawah untuk mengubah ukuran.</p>
                            </div>
                            <span id="sid-page-count" class="text-[10px] font-mono uppercase tracking-widest text-subtext"></span>
                        </div>
                        <div id="sid-preview"></div>
                    </div>
                </div>

                <div class="xl:col-span-4 space-y-4 sid-print-hide">
                    <div class="editorial-card p-5 space-y-4">
                        <div>
                            <h2 class="font-display text-xl font-bold uppercase text-heading">Gambar Overlay</h2>
                            <p class="text-[11px] text-subtext mt-1">Tambahkan gambar yang ingin ditempel ke dokumen.</p>
                        </div>

                        <div id="sid-image-dropzone"
                             role="button"
                             tabindex="0"
                             aria-label="Pilih gambar overlay"
                             class="tool-dropzone flex flex-col items-center justify-center gap-2 border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 px-4 py-6 text-center cursor-pointer transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                            <svg class="w-8 h-8 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 16V4m0 0L8 8m4-4l4 4M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                            <p class="text-xs font-bold uppercase tracking-wider text-heading">Upload Gambar</p>
                            <p class="text-[10px] text-subtext">PNG, JPG, WebP</p>
                            <input id="sid-image-input" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only">
                        </div>
                        <p id="sid-image-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>

                        <div id="sid-editor" class="hidden space-y-4 border-t border-slate-200 dark:border-slate-800 pt-4">
                            <div class="sid-crop-host border border-slate-300 dark:border-slate-700">
                                <img id="sid-crop-image" alt="Preview gambar yang akan ditempel">
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="sid-filter" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Filter</label>
                                    <select id="sid-filter" class="input-theme w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#131924] px-2 py-2 text-xs text-heading focus:border-[#0096c7] focus:outline-none">
                                        <option value="original">Asli</option>
                                        <option value="auto">Auto (Putih Kertas)</option>
                                        <option value="lighten">Cerah</option>
                                        <option value="magic">Magic Color</option>
                                        <option value="grayscale">Grayscale</option>
                                        <option value="bw">Hitam Putih</option>
                                        <option value="enhance">Enhance</option>
                                        <option value="noshadow">No Shadow</option>
                                    </select>
                                    <p class="mt-1 text-[10px] text-subtext">Auto, Cerah, dan No Shadow memutihkan latar kertas.</p>
                                </div>

                            </div>

                            <div>
                                <label for="sid-page" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Halaman Tujuan</label>
                                <select id="sid-page" class="input-theme w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#131924] px-2 py-2 text-xs text-heading focus:border-[#0096c7] focus:outline-none"></select>
                            </div>

                            <label class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-widest text-subtext cursor-pointer">
                                <input id="sid-transparent-bg" type="checkbox" class="checkbox checkbox-primary checkbox-sm">
                                Hapus latar putih (transparan)
                            </label>
                            <p class="text-[10px] leading-relaxed text-subtext">Centang untuk tanda tangan atau stempel. Biarkan mati agar latar tetap putih seperti kertas.</p>

                            <button id="sid-apply-image" type="button" class="w-full bg-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0077b6]">
                                Tempel ke Dokumen
                            </button>
                        </div>
                    </div>

                    <div id="sid-actions" class="editorial-card p-5 space-y-3 hidden">
                        <h2 class="font-display text-xl font-bold uppercase text-heading">Hasil</h2>
                        <p id="sid-overlay-count" class="text-[11px] text-subtext"></p>
                        <button id="sid-download-pdf" type="button" class="w-full bg-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0077b6]">
                            Unduh PDF
                        </button>
                        <button id="sid-print" type="button" class="w-full border border-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white">
                            Cetak / Simpan PDF
                        </button>
                        <button id="sid-clear-overlays" type="button" class="w-full border border-rose-300 px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-rose-600 transition-colors hover:bg-rose-500 hover:text-white dark:border-rose-700 dark:text-rose-400">
                            Hapus Semua Gambar
                        </button>
                    </div>

                    <div class="border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4 sid-print-hide">
                        <p class="text-[11px] leading-relaxed text-subtext">
                            <strong class="text-heading">Privasi:</strong> PDF dan gambar overlay diproses di browser; file tidak dikirim ke server.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app-public>
