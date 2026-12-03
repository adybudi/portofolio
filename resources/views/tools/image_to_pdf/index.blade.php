<x-layouts.app-public :settings="$settings">
    @push('scripts')
        @vite('resources/js/tools/index.js')
    @endpush

    <div class="py-16 sm:py-24 relative" data-tool="image-to-pdf">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-10 space-y-4">
                <a href="{{ route('tools.index') }}" class="inline-flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] hover:underline">
                    <span>&larr;</span>
                    <span>Semua Tools</span>
                </a>

                <div class="flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] dark:text-[#48cae4]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6M9 8h6m-9 9V5a2 2 0 012-2h8l4 4v14a2 2 0 01-2 2H6a2 2 0 01-2-2z"/></svg>
                    <span>PDF Tool</span>
                </div>

                <h1 class="font-display text-5xl sm:text-6xl font-extrabold text-heading uppercase tracking-tight leading-none">
                    IMAGE TO PDF
                </h1>
                <div class="accent-line"></div>
                <p class="text-subtext text-sm leading-relaxed max-w-2xl">
                    Gabungkan gambar JPG, PNG, atau WebP menjadi satu PDF. Atur urutan, rotasi, ukuran kertas, margin, dan orientasi. Semua diproses di browser.
                </p>
            </div>

            <div class="space-y-5">
                <!-- Upload -->
                <section class="editorial-card p-5 sm:p-6 space-y-4">
                    <div id="i2p-dropzone"
                         role="button"
                         tabindex="0"
                         aria-label="Pilih gambar untuk dijadikan PDF"
                         class="tool-dropzone flex flex-col items-center justify-center gap-3 border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 px-6 py-10 text-center cursor-pointer transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                        <svg class="w-10 h-10 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 6h16a1 1 0 011 1v10a1 1 0 01-1 1H4a1 1 0 01-1-1V7a1 1 0 011-1z"/></svg>
                        <p class="text-sm font-bold uppercase tracking-wider text-heading">Tarik &amp; lepas gambar di sini</p>
                        <p class="text-[11px] text-subtext">JPG, PNG, WebP · maks 50 gambar · 20 MB/file · total 200 MB</p>
                        <input id="i2p-input" type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
                    </div>

                    <div id="i2p-progress" class="hidden space-y-2" role="status" aria-live="polite">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Memproses gambar</p>
                            <p id="i2p-progress-text" class="text-[10px] font-mono uppercase tracking-widest text-subtext">0 / 0</p>
                        </div>
                        <div class="h-2 overflow-hidden bg-slate-200 dark:bg-slate-800">
                            <div id="i2p-progress-bar" class="h-full bg-[#0096c7] transition-all" style="width: 0%"></div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <p id="i2p-summary" class="text-[11px] font-mono uppercase tracking-wider text-subtext">Belum ada gambar.</p>
                        <p id="i2p-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                    </div>
                </section>

                <!-- List -->
                <section id="i2p-list-card" class="editorial-card p-5 sm:p-6 space-y-4 hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Daftar Gambar</p>
                            <h2 class="font-display text-2xl font-bold uppercase text-heading">Urutan Halaman</h2>
                        </div>
                        <button id="i2p-clear" type="button"
                                class="border border-slate-300 dark:border-slate-700 px-4 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-rose-400 hover:text-rose-500 disabled:cursor-not-allowed disabled:opacity-40">
                            Hapus Semua
                        </button>
                    </div>

                    <ul id="i2p-list" class="space-y-2"></ul>
                    <p id="i2p-empty" class="py-8 text-center text-[11px] uppercase tracking-widest text-subtext">Belum ada gambar.</p>
                </section>

                <!-- Settings -->
                <section id="i2p-settings" class="editorial-card p-5 sm:p-6 space-y-4 hidden">
                    <div>
                        <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Pengaturan PDF</p>
                        <h2 class="font-display text-2xl font-bold uppercase text-heading">Ukuran &amp; Margin</h2>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="i2p-paper" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Ukuran Kertas</label>
                            <select id="i2p-paper" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                <option value="a4" selected>A4</option>
                                <option value="letter">Letter</option>
                                <option value="legal">Legal</option>
                                <option value="fit">Fit to image</option>
                            </select>
                        </div>
                        <div>
                            <label for="i2p-orientation" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Orientasi</label>
                            <select id="i2p-orientation" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                <option value="auto" selected>Otomatis</option>
                                <option value="portrait">Portrait</option>
                                <option value="landscape">Landscape</option>
                            </select>
                        </div>
                        <div>
                            <label for="i2p-margin" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Margin</label>
                            <select id="i2p-margin" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                <option value="0">0 mm</option>
                                <option value="10" selected>10 mm</option>
                                <option value="20">20 mm</option>
                            </select>
                        </div>
                    </div>

                    <p class="text-[10px] text-subtext">Satu gambar per halaman. Background halaman putih. Gambar transparan akan diratakan ke putih.</p>

                    <div class="flex flex-wrap items-center gap-2 border-t border-slate-200 dark:border-slate-800 pt-4">
                        <button id="i2p-download" type="button" disabled
                                class="bg-[#0096c7] px-5 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0077b6] disabled:cursor-not-allowed disabled:opacity-40">
                            Unduh PDF
                        </button>
                    </div>

                    <p id="i2p-export-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                </section>
            </div>

            <div class="mt-8 flex items-start gap-3 border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                <svg class="w-5 h-5 shrink-0 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                <p class="text-[11px] leading-relaxed text-subtext">
                    <strong class="text-heading">Privasi:</strong> gambar tidak pernah dikirim ke server. Normalisasi dan pembuatan PDF diproses sepenuhnya di browser kamu.
                </p>
            </div>
        </div>
    </div>
</x-layouts.app-public>
