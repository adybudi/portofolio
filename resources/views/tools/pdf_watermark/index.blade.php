<x-layouts.app-public :settings="$settings">
    @push('scripts')
        @vite('resources/js/tools/index.js')
    @endpush

    @push('head')
        <style>
            #pw-preview {
                display: block;
                max-width: 100%;
                height: auto;
                background: #fff;
            }
            #pw-loader-bar {
                transition: width .2s ease;
            }
            .pw-tab.is-active {
                border-color: #0096c7;
                color: #0096c7;
                background: rgba(0, 150, 199, .08);
            }
            @media (prefers-reduced-motion: reduce) {
                #pw-loader-bar { transition: none; }
            }
        </style>
    @endpush

    <div class="py-16 sm:py-24 relative" data-tool="pdf-watermark">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-10 space-y-4">
                <a href="{{ route('tools.index') }}" class="inline-flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] hover:underline">
                    <span>&larr;</span>
                    <span>Semua Tools</span>
                </a>

                <div class="flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] dark:text-[#48cae4]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 3h7l4 4v14a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 3v5h5M9 13h6M9 17h4"/></svg>
                    <span>PDF Tool</span>
                </div>

                <h1 class="font-display text-5xl sm:text-6xl font-extrabold text-heading uppercase tracking-tight leading-none">
                    PDF PAGE NUMBERS &amp; WATERMARK
                </h1>
                <div class="accent-line"></div>
                <p class="text-subtext text-sm leading-relaxed max-w-2xl">
                    Tambah nomor halaman atau watermark teks/gambar ke PDF. Atur posisi, opacity, rotasi, dan range halaman langsung di browser tanpa upload.
                </p>
            </div>

            <div class="space-y-5">
                <section class="editorial-card p-5 sm:p-7 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 1</p>
                            <h2 class="font-display text-2xl font-bold uppercase text-heading">Upload PDF</h2>
                            <p class="text-[11px] text-subtext mt-1">Maksimal 100 MB dan 500 halaman.</p>
                        </div>
                        <p id="pw-summary" class="text-[10px] font-mono uppercase tracking-widest text-subtext">Belum ada file.</p>
                    </div>

                    <div id="pw-dropzone" role="button" tabindex="0" aria-label="Pilih file PDF"
                         class="tool-dropzone flex flex-col items-center justify-center gap-3 border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 px-6 py-12 text-center cursor-pointer transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                        <svg class="w-12 h-12 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 3h7l4 4v14a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 3v5h5M8 13h8M8 17h5"/></svg>
                        <p class="text-sm font-bold uppercase tracking-wider text-heading">Tarik &amp; lepas PDF di sini</p>
                        <p class="text-[11px] text-subtext">atau klik untuk memilih file .pdf</p>
                        <input id="pw-input" type="file" accept=".pdf,application/pdf" class="sr-only">
                    </div>
                    <p id="pw-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                </section>

                <section id="pw-loader" class="editorial-card p-6 hidden" role="status" aria-live="polite">
                    <div class="flex items-center gap-4">
                        <svg class="h-8 w-8 animate-spin text-[#0096c7]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <div class="min-w-0 flex-1">
                            <p id="pw-loader-text" class="text-sm font-bold uppercase tracking-wider text-heading">Membaca PDF...</p>
                            <div class="mt-2 h-2 overflow-hidden bg-slate-200 dark:bg-slate-800" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                                <div id="pw-loader-bar" class="h-full bg-[#0096c7]" style="width: 0%"></div>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="pw-workspace" class="hidden grid grid-cols-1 xl:grid-cols-12 gap-5">
                    <div class="xl:col-span-7 space-y-4">
                        <div class="editorial-card p-4 sm:p-5">
                            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                                <div>
                                    <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Preview</p>
                                    <p id="pw-file-name" class="mt-1 truncate text-sm font-bold text-heading"></p>
                                </div>
                                <label class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-widest text-subtext">
                                    Halaman
                                    <select id="pw-preview-page" class="input-theme border border-slate-300 bg-white px-2 py-1 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]"></select>
                                </label>
                            </div>
                            <div class="overflow-auto border border-slate-200 bg-slate-100 p-3 dark:border-slate-800 dark:bg-[#0b0f17]">
                                <canvas id="pw-preview" width="600" height="800"></canvas>
                            </div>
                            <p class="mt-2 text-[10px] text-subtext">Preview bersifat perkiraan; hasil final mengikuti koordinat PDF.</p>
                        </div>
                    </div>

                    <div class="xl:col-span-5 space-y-4">
                        <div class="editorial-card p-4 sm:p-5">
                            <div class="grid grid-cols-2 gap-2 mb-4" role="tablist" aria-label="Jenis penanda PDF">
                                <button id="pw-tab-numbers" type="button" role="tab" aria-selected="true" class="pw-tab is-active border border-slate-200 px-3 py-3 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors dark:border-slate-800">
                                    Nomor Halaman
                                </button>
                                <button id="pw-tab-watermark" type="button" role="tab" aria-selected="false" class="pw-tab border border-slate-200 px-3 py-3 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors dark:border-slate-800">
                                    Watermark
                                </button>
                            </div>

                            <div id="pw-panel-numbers" class="space-y-4">
                                <div>
                                    <label for="pw-number-preset" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Format</label>
                                    <select id="pw-number-preset" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                        <option value="{page}">{page}</option>
                                        <option value="{page} / {total}" selected>{page} / {total}</option>
                                        <option value="Halaman {page} dari {total}">Halaman {page} dari {total}</option>
                                        <option value="custom">Custom...</option>
                                    </select>
                                </div>
                                <div id="pw-number-custom-wrap" class="hidden">
                                    <label for="pw-number-template" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Custom template</label>
                                    <input id="pw-number-template" type="text" value="{page} / {total}" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                    <p class="mt-1 text-[10px] text-subtext">Gunakan {page}, {total}, {filename}, {date}.</p>
                                </div>
                                <div>
                                    <label for="pw-number-position" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Posisi</label>
                                    <select id="pw-number-position" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                        <option value="bottom-center" selected>Tengah bawah</option>
                                        <option value="bottom-left">Kiri bawah</option>
                                        <option value="bottom-right">Kanan bawah</option>
                                        <option value="top-center">Tengah atas</option>
                                        <option value="top-left">Kiri atas</option>
                                        <option value="top-right">Kanan atas</option>
                                    </select>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="pw-number-font" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Font</label>
                                        <select id="pw-number-font" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                            <option value="Helvetica" selected>Helvetica</option>
                                            <option value="TimesRoman">Times</option>
                                            <option value="Courier">Courier</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="pw-number-size" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Ukuran</label>
                                        <input id="pw-number-size" type="number" min="6" max="48" value="10" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="pw-number-color" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Warna</label>
                                        <input id="pw-number-color" type="color" value="#333333" class="h-9 w-full border border-slate-300 bg-white p-1 dark:border-slate-700 dark:bg-[#131924]">
                                    </div>
                                    <div>
                                        <label for="pw-number-margin" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Margin (mm)</label>
                                        <input id="pw-number-margin" type="number" min="0" max="50" value="12" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                    </div>
                                </div>
                                <div>
                                    <label for="pw-number-opacity" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Opacity <span id="pw-number-opacity-value" class="text-[#0096c7]">1</span></label>
                                    <input id="pw-number-opacity" type="range" min="0.1" max="1" step="0.05" value="1" class="range range-primary range-sm w-full">
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="pw-number-start" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Mulai nomor</label>
                                        <input id="pw-number-start" type="number" min="0" max="9999" value="1" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                    </div>
                                    <div>
                                        <label for="pw-number-range" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Range halaman</label>
                                        <input id="pw-number-range" type="text" placeholder="Semua" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                    </div>
                                </div>
                                <label class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-widest text-subtext cursor-pointer">
                                    <input id="pw-number-skip" type="checkbox" class="checkbox checkbox-primary checkbox-sm">
                                    Lewati halaman pertama
                                </label>
                            </div>

                            <div id="pw-panel-watermark" class="hidden space-y-4">
                                <div>
                                    <label for="pw-watermark-type" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Jenis</label>
                                    <select id="pw-watermark-type" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                        <option value="text" selected>Teks</option>
                                        <option value="image">Gambar</option>
                                    </select>
                                </div>
                                <div id="pw-watermark-text-wrap" class="space-y-4">
                                    <div>
                                        <label for="pw-watermark-text" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Teks watermark</label>
                                        <input id="pw-watermark-text" type="text" value="RAHASIA" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                    </div>
                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label for="pw-watermark-size" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Ukuran</label>
                                            <input id="pw-watermark-size" type="number" min="8" max="200" value="48" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                        </div>
                                        <div>
                                            <label for="pw-watermark-color" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Warna</label>
                                            <input id="pw-watermark-color" type="color" value="#999999" class="h-9 w-full border border-slate-300 bg-white p-1 dark:border-slate-700 dark:bg-[#131924]">
                                        </div>
                                    </div>
                                </div>
                                <div id="pw-watermark-image-wrap" class="hidden space-y-3">
                                    <div>
                                        <label for="pw-watermark-image" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Gambar watermark (PNG/JPG, maks 10 MB)</label>
                                        <input id="pw-watermark-image" type="file" accept="image/png,image/jpeg" class="block w-full text-xs text-subtext">
                                    </div>
                                    <div>
                                        <label for="pw-watermark-scale" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Skala lebar halaman (%)</label>
                                        <input id="pw-watermark-scale" type="number" min="5" max="100" value="40" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="pw-watermark-layout" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Layout</label>
                                        <select id="pw-watermark-layout" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                            <option value="center" selected>Tengah</option>
                                            <option value="tile">Tile</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="pw-watermark-rotation" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Rotasi (°)</label>
                                        <input id="pw-watermark-rotation" type="number" min="-180" max="180" value="-30" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="pw-watermark-opacity" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Opacity <span id="pw-watermark-opacity-value" class="text-[#0096c7]">0.25</span></label>
                                        <input id="pw-watermark-opacity" type="range" min="0.05" max="1" step="0.05" value="0.25" class="range range-primary range-sm w-full">
                                    </div>
                                    <div>
                                        <label for="pw-watermark-gap" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Jarak tile (px)</label>
                                        <input id="pw-watermark-gap" type="number" min="20" max="400" value="80" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                    </div>
                                </div>
                                <div>
                                    <label for="pw-watermark-range" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Range halaman</label>
                                    <input id="pw-watermark-range" type="text" placeholder="Semua" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                </div>
                            </div>

                            <button id="pw-apply" type="button" class="mt-5 w-full bg-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0077b6] disabled:cursor-not-allowed disabled:opacity-40">
                                Terapkan &amp; Unduh PDF
                            </button>
                            <p id="pw-export-status" role="status" aria-live="polite" class="mt-2 text-xs text-subtext"></p>
                        </div>
                    </div>
                </section>

                <div class="border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                    <p class="text-[11px] leading-relaxed text-subtext">
                        <strong class="text-heading">Privasi:</strong> PDF diproses sepenuhnya di browser. File tidak dikirim ke server.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app-public>
