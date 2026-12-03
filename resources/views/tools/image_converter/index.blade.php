<x-layouts.app-public :settings="$settings">
    @push('scripts')
        @vite('resources/js/tools/index.js')
    @endpush

    @push('head')
        <style>
            .ic-thumb {
                width: 3.5rem;
                height: 3.5rem;
                object-fit: cover;
                background: #e2e8f0;
            }
            .dark .ic-thumb { background: #0b0f17; }
            #ic-progress-bar { transition: width .2s ease; }
            @media (prefers-reduced-motion: reduce) { #ic-progress-bar { transition: none; } }
        </style>
    @endpush

    <div class="py-16 sm:py-24 relative" data-tool="image-converter">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-10 space-y-4">
                <a href="{{ route('tools.index') }}" class="inline-flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] hover:underline">
                    <span>&larr;</span><span>Semua Tools</span>
                </a>
                <div class="flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] dark:text-[#48cae4]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 6h16a1 1 0 011 1v10a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1z"/></svg>
                    <span>Image Tool</span>
                </div>
                <h1 class="font-display text-5xl sm:text-6xl font-extrabold text-heading uppercase tracking-tight leading-none">IMAGE CONVERTER</h1>
                <div class="accent-line"></div>
                <p class="text-subtext text-sm leading-relaxed max-w-2xl">
                    Konversi JPG, PNG, dan WebP serta resize gambar secara batch. Atur format, kualitas, dan dimensi, lalu unduh per file atau ZIP. Semua diproses di browser.
                </p>
            </div>

            <div class="space-y-5">
                <section class="editorial-card p-5 sm:p-7 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 1</p>
                            <h2 class="font-display text-2xl font-bold uppercase text-heading">Upload Gambar</h2>
                            <p class="text-[11px] text-subtext mt-1">Maksimal 30 file · 25 MB/file · total 300 MB.</p>
                        </div>
                        <p id="ic-summary" class="text-[10px] font-mono uppercase tracking-widest text-subtext">Belum ada file.</p>
                    </div>

                    <div id="ic-dropzone" role="button" tabindex="0" aria-label="Pilih gambar"
                         class="tool-dropzone flex flex-col items-center justify-center gap-3 border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 px-6 py-12 text-center cursor-pointer transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                        <svg class="w-12 h-12 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 6h16a1 1 0 011 1v10a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1z"/></svg>
                        <p class="text-sm font-bold uppercase tracking-wider text-heading">Tarik &amp; lepas gambar di sini</p>
                        <p class="text-[11px] text-subtext">JPG, PNG, atau WebP</p>
                        <input id="ic-input" type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
                    </div>
                    <p id="ic-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                </section>

                <section class="editorial-card p-5 sm:p-7 space-y-5">
                    <div>
                        <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 2</p>
                        <h2 class="font-display text-2xl font-bold uppercase text-heading">Atur Output</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="ic-format" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Format</label>
                            <select id="ic-format" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                <option value="jpeg" selected>JPG</option>
                                <option value="png">PNG</option>
                                <option value="webp">WebP</option>
                            </select>
                        </div>
                        <div>
                            <label for="ic-quality" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Kualitas <span id="ic-quality-value" class="text-[#0096c7]">80%</span></label>
                            <input id="ic-quality" type="range" min="10" max="100" value="80" step="1" class="range range-primary range-sm w-full">
                        </div>
                        <div>
                            <label for="ic-resize-mode" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Resize</label>
                            <select id="ic-resize-mode" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                <option value="none" selected>Tidak diubah</option>
                                <option value="max">Maks dimensi</option>
                                <option value="percent">Persentase</option>
                                <option value="exact">Lebar × tinggi</option>
                            </select>
                        </div>
                    </div>

                    <div id="ic-resize-options" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div id="ic-max-wrap" class="hidden">
                            <label for="ic-max-dimension" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Maks dimensi (px)</label>
                            <input id="ic-max-dimension" type="number" min="1" max="10000" value="1920" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                        </div>
                        <div id="ic-percent-wrap" class="hidden">
                            <label for="ic-percent" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Persentase (%)</label>
                            <input id="ic-percent" type="number" min="10" max="200" value="100" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                        </div>
                        <div id="ic-exact-wrap" class="hidden space-y-2">
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label for="ic-width" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Lebar</label>
                                    <input id="ic-width" type="number" min="1" max="10000" value="1920" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                </div>
                                <div>
                                    <label for="ic-height" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Tinggi</label>
                                    <input id="ic-height" type="number" min="1" max="10000" value="1080" class="input-theme w-full border border-slate-300 bg-white px-3 py-2 text-xs text-heading dark:border-slate-700 dark:bg-[#131924]">
                                </div>
                            </div>
                            <label class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-widest text-subtext cursor-pointer">
                                <input id="ic-keep-ratio" type="checkbox" checked class="checkbox checkbox-primary checkbox-sm">
                                Jaga rasio aspek
                            </label>
                        </div>
                        <div>
                            <label for="ic-bg-color" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Background JPG</label>
                            <input id="ic-bg-color" type="color" value="#ffffff" class="h-9 w-full border border-slate-300 bg-white p-1 dark:border-slate-700 dark:bg-[#131924]">
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button id="ic-convert" type="button" class="bg-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0077b6] disabled:cursor-not-allowed disabled:opacity-40">Konversi semua</button>
                        <button id="ic-download-all" type="button" class="border border-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">Unduh ZIP</button>
                        <button id="ic-clear" type="button" class="border border-slate-300 px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-rose-400 hover:text-rose-500 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700">Bersihkan</button>
                    </div>

                    <div id="ic-progress-wrap" class="hidden h-2 overflow-hidden bg-slate-200 dark:bg-slate-800" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="Progres konversi">
                        <div id="ic-progress-bar" class="h-full bg-[#0096c7]" style="width: 0%"></div>
                    </div>
                    <p id="ic-export-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                </section>

                <section class="editorial-card p-5 sm:p-7">
                    <ul id="ic-list" class="space-y-2"></ul>
                    <p id="ic-empty" class="py-8 text-center text-[11px] text-subtext">Belum ada gambar.</p>
                </section>

                <div class="border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                    <p class="text-[11px] leading-relaxed text-subtext">
                        <strong class="text-heading">Privasi:</strong> Gambar diproses sepenuhnya di browser. File tidak dikirim ke server; metadata EXIF dibuang saat re-encode.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app-public>
