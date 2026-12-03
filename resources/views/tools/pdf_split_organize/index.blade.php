<x-layouts.app-public :settings="$settings">
    @push('scripts')
        @vite('resources/js/tools/index.js')
    @endpush

    @push('head')
        <style>
            .pso-page-card {
                min-width: 0;
            }
            .pso-page-card:focus-visible {
                outline: 2px solid #0096c7;
                outline-offset: 2px;
            }
            .pso-thumb {
                aspect-ratio: 3 / 4;
                width: 100%;
                object-fit: contain;
                background: #f1f5f9;
                transition: transform .2s ease;
            }
            .dark .pso-thumb {
                background: #0b0f17;
            }
            #pso-loader-bar,
            #pso-export-progress {
                transition: width .2s ease;
            }
            @media (prefers-reduced-motion: reduce) {
                .pso-thumb,
                #pso-loader-bar,
                #pso-export-progress {
                    transition: none;
                }
            }
        </style>
    @endpush

    <div class="py-16 sm:py-24 relative" data-tool="pdf-split-organize">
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
                    PDF SPLIT &amp; ORGANIZE
                </h1>
                <div class="accent-line"></div>
                <p class="text-subtext text-sm leading-relaxed max-w-2xl">
                    Pilih, putar, hapus, dan atur urutan halaman PDF langsung di browser. Unduh PDF baru, pisahkan per halaman, atau split berdasarkan range. File tidak dikirim ke server.
                </p>
            </div>

            <div class="space-y-6">
                <section class="editorial-card p-5 sm:p-7">
                    <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
                        <div>
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 1</p>
                            <h2 class="font-display text-2xl font-bold uppercase text-heading">Upload PDF</h2>
                            <p class="text-[11px] text-subtext mt-1">Satu file PDF, maksimal 100 MB dan 500 halaman.</p>
                        </div>
                        <p id="pso-summary" class="text-[10px] font-mono uppercase tracking-widest text-subtext">Belum ada file.</p>
                    </div>

                    <div id="pso-dropzone" role="button" tabindex="0" aria-label="Pilih file PDF"
                         class="tool-dropzone flex flex-col items-center justify-center gap-3 border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 px-6 py-12 text-center cursor-pointer transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                        <svg class="w-12 h-12 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 3h7l4 4v14a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 3v5h5M8 13h8M8 17h5"/></svg>
                        <p class="text-sm font-bold uppercase tracking-wider text-heading">Tarik &amp; lepas PDF di sini</p>
                        <p class="text-[11px] text-subtext">atau klik untuk memilih file .pdf</p>
                        <input id="pso-input" type="file" accept=".pdf,application/pdf" class="sr-only">
                    </div>
                    <p id="pso-status" role="status" aria-live="polite" class="mt-3 text-xs text-subtext"></p>
                </section>

                <section id="pso-loader" class="editorial-card p-6 hidden" role="status" aria-live="polite">
                    <div class="flex items-center gap-4">
                        <svg class="h-8 w-8 animate-spin text-[#0096c7]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <div class="min-w-0 flex-1">
                            <p id="pso-loader-text" class="text-sm font-bold uppercase tracking-wider text-heading">Membaca PDF...</p>
                            <div class="mt-2 h-2 overflow-hidden bg-slate-200 dark:bg-slate-800" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="Progres memuat PDF">
                                <div id="pso-loader-bar" class="h-full bg-[#0096c7]" style="width: 0%"></div>
                            </div>
                            <p id="pso-loader-progress" class="mt-1 text-[10px] font-mono uppercase tracking-widest text-subtext">0%</p>
                        </div>
                    </div>
                </section>

                <section id="pso-workspace" class="hidden space-y-5">
                    <div class="editorial-card p-5 sm:p-6">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-0">
                                <p id="pso-file-name" class="truncate text-sm font-bold text-heading"></p>
                                <p id="pso-selection" class="mt-1 text-[11px] font-mono uppercase tracking-widest text-subtext"></p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button id="pso-select-all" type="button" class="border border-slate-300 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] dark:border-slate-700">Pilih semua</button>
                                <button id="pso-clear-selection" type="button" class="border border-slate-300 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] dark:border-slate-700">Kosongkan</button>
                                <button id="pso-reset" type="button" class="border border-slate-300 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] dark:border-slate-700">Reset</button>
                            </div>
                        </div>
                    </div>

                    <div id="pso-empty" class="editorial-card p-8 text-center hidden">
                        <p class="text-sm font-bold uppercase tracking-wider text-heading">Semua halaman dihapus</p>
                        <p class="mt-1 text-[11px] text-subtext">Klik Reset untuk mengembalikan halaman.</p>
                    </div>

                    <div id="pso-pages" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3"></div>

                    <div class="editorial-card p-5 sm:p-6 space-y-4">
                        <div>
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 2</p>
                            <h2 class="font-display text-xl font-bold uppercase text-heading">Unduh Hasil</h2>
                            <p class="text-[11px] text-subtext mt-1">Urutan dan rotasi mengikuti halaman di workspace.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button id="pso-download-pdf" type="button" class="bg-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0077b6] disabled:cursor-not-allowed disabled:opacity-40">
                                Unduh PDF
                            </button>
                            <button id="pso-split-pages" type="button" class="border border-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                                Split per halaman
                            </button>
                        </div>

                        <div class="border-t border-slate-200 dark:border-slate-800 pt-4 space-y-2">
                            <label for="pso-range" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext">Split berdasarkan halaman asli</label>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input id="pso-range" type="text" inputmode="numeric" placeholder="Contoh: 1-3, 5, 8-10" class="input-theme min-w-0 flex-1 border border-slate-300 bg-white px-3 py-2 text-xs text-heading focus:border-[#0096c7] focus:outline-none dark:border-slate-700 dark:bg-[#131924]">
                                <button id="pso-split-range" type="button" class="border border-[#0096c7] px-4 py-2 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">Split range</button>
                            </div>
                            <p class="text-[10px] leading-relaxed text-subtext">Range memakai nomor halaman asli PDF. Halaman yang sudah dihapus dari workspace tidak disertakan.</p>
                        </div>

                        <div class="hidden h-2 overflow-hidden bg-slate-200 dark:bg-slate-800" id="pso-export-progress-wrap" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="Progres export">
                            <div id="pso-export-progress" class="h-full bg-[#0096c7]" style="width: 0%"></div>
                        </div>
                        <p id="pso-export-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                    </div>
                </section>

                <div class="border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                    <p class="text-[11px] leading-relaxed text-subtext">
                        <strong class="text-heading">Privasi:</strong> PDF diproses sepenuhnya di browser. File tidak diunggah ke server.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app-public>
