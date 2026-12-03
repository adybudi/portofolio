<x-layouts.app-public :settings="$settings">
    @push('scripts')
        @vite('resources/js/tools/index.js')
    @endpush

    @push('head')
        <style>
            .heic-thumb {
                width: 3.5rem;
                height: 3.5rem;
                object-fit: cover;
                background: #e2e8f0;
            }
            .dark .heic-thumb {
                background: #0b0f17;
            }
            #heic-progress-bar {
                transition: width .2s ease;
            }
            @media (prefers-reduced-motion: reduce) {
                #heic-progress-bar {
                    transition: none;
                }
            }
        </style>
    @endpush

    <div class="py-16 sm:py-24 relative" data-tool="heic-to-jpg">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-10 space-y-4">
                <a href="{{ route('tools.index') }}" class="inline-flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] hover:underline">
                    <span>&larr;</span>
                    <span>Semua Tools</span>
                </a>

                <div class="flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] dark:text-[#48cae4]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 6h16a1 1 0 011 1v10a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1z"/></svg>
                    <span>Image Tool</span>
                </div>

                <h1 class="font-display text-5xl sm:text-6xl font-extrabold text-heading uppercase tracking-tight leading-none">
                    HEIC TO JPG
                </h1>
                <div class="accent-line"></div>
                <p class="text-subtext text-sm leading-relaxed max-w-2xl">
                    Konversi foto iPhone HEIC/HEIF ke JPG, PNG, atau WebP langsung di browser. Batch, atur kualitas dan ukuran, lalu unduh hasilnya. File tidak dikirim ke server.
                </p>
            </div>

            <div class="space-y-5">
                <section class="editorial-card p-5 sm:p-7 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 1</p>
                            <h2 class="font-display text-2xl font-bold uppercase text-heading">Upload Foto HEIC</h2>
                            <p class="text-[11px] text-subtext mt-1">Maksimal 20 file · 20 MB/file · total 200 MB.</p>
                        </div>
                        <p id="heic-summary" class="text-[10px] font-mono uppercase tracking-widest text-subtext">Belum ada file.</p>
                    </div>

                    <div id="heic-dropzone" role="button" tabindex="0" aria-label="Pilih file HEIC"
                         class="tool-dropzone flex flex-col items-center justify-center gap-3 border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 px-6 py-12 text-center cursor-pointer transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                        <svg class="w-12 h-12 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 6h16a1 1 0 011 1v10a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1z"/></svg>
                        <p class="text-sm font-bold uppercase tracking-wider text-heading">Tarik &amp; lepas HEIC/HEIF di sini</p>
                        <p class="text-[11px] text-subtext">atau klik untuk memilih file</p>
                        <input id="heic-input" type="file" accept=".heic,.heif,image/heic,image/heif,image/heic-sequence,image/heif-sequence" multiple class="sr-only">
                    </div>
                    <p id="heic-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                </section>

                <section class="editorial-card p-5 sm:p-7 space-y-5">
                    <div>
                        <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 2</p>
                        <h2 class="font-display text-2xl font-bold uppercase text-heading">Atur Output</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="heic-format" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Format</label>
                            <select id="heic-format" class="input-theme w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#131924] px-3 py-2 text-xs text-heading focus:border-[#0096c7] focus:outline-none">
                                <option value="jpeg">JPG</option>
                                <option value="png">PNG</option>
                                <option value="webp">WebP</option>
                            </select>
                        </div>

                        <div>
                            <label for="heic-quality" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Kualitas <span id="heic-quality-value" class="text-[#0096c7]">85%</span></label>
                            <input id="heic-quality" type="range" min="70" max="95" value="85" step="1" class="range range-primary range-sm w-full">
                        </div>

                        <div>
                            <label for="heic-max-dimension" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Max dimensi (px)</label>
                            <input id="heic-max-dimension" type="number" min="0" max="10000" step="1" value="0" placeholder="0 = asli" class="input-theme w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#131924] px-3 py-2 text-xs text-heading focus:border-[#0096c7] focus:outline-none">
                            <p class="mt-1 text-[10px] text-subtext">0 = ukuran asli.</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button id="heic-convert" type="button" class="bg-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0077b6] disabled:cursor-not-allowed disabled:opacity-40">
                            Konversi semua
                        </button>
                        <button id="heic-download-all" type="button" class="border border-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                            Unduh ZIP
                        </button>
                        <button id="heic-clear" type="button" class="border border-slate-300 px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-rose-400 hover:text-rose-500 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700">
                            Bersihkan
                        </button>
                    </div>

                    <div id="heic-progress-wrap" class="hidden h-2 overflow-hidden bg-slate-200 dark:bg-slate-800" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="Progres konversi">
                        <div id="heic-progress-bar" class="h-full bg-[#0096c7]" style="width: 0%"></div>
                    </div>
                    <p id="heic-export-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                </section>

                <section class="editorial-card p-5 sm:p-7">
                    <ul id="heic-list" class="space-y-2"></ul>
                    <p id="heic-empty" class="py-8 text-center text-[11px] text-subtext">Belum ada file yang dipilih.</p>
                </section>

                <div class="border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                    <p class="text-[11px] leading-relaxed text-subtext">
                        <strong class="text-heading">Privasi:</strong> Konversi dilakukan sepenuhnya di browser. Metadata foto, termasuk lokasi/GPS, dihapus saat re-encode.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app-public>
