<x-layouts.app-public :settings="$settings">
    @push('scripts')
        @vite('resources/js/tools/index.js')
    @endpush

    <div class="py-16 sm:py-24 relative" data-tool="pdf-to-jpg">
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
                    PDF TO JPG
                </h1>
                <div class="accent-line"></div>
                <p class="text-subtext text-sm leading-relaxed max-w-2xl">
                    Konversi halaman PDF menjadi gambar JPG atau PNG. Pilih DPI, kualitas, dan range halaman, lalu unduh per file atau ZIP. Semua diproses di browser.
                </p>
            </div>

            <div class="space-y-5">
                <!-- Upload -->
                <section class="editorial-card p-5 sm:p-6 space-y-4">
                    <div id="p2j-dropzone"
                         role="button"
                         tabindex="0"
                         aria-label="Pilih file PDF"
                         class="tool-dropzone flex flex-col items-center justify-center gap-3 border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 px-6 py-10 text-center cursor-pointer transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                        <svg class="w-10 h-10 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6M9 8h6m-9 9V5a2 2 0 012-2h8l4 4v14a2 2 0 01-2 2H6a2 2 0 01-2-2z"/></svg>
                        <p class="text-sm font-bold uppercase tracking-wider text-heading">Tarik &amp; lepas PDF di sini</p>
                        <p class="text-[11px] text-subtext">1 file PDF · maks 100 MB · maks 500 halaman</p>
                        <input id="p2j-input" type="file" accept=".pdf,application/pdf" class="sr-only">
                    </div>

                    <p id="p2j-summary" class="text-[11px] font-mono uppercase tracking-wider text-subtext">Belum ada PDF.</p>
                    <p id="p2j-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                </section>

                <!-- Settings -->
                <section id="p2j-settings" class="editorial-card p-5 sm:p-6 space-y-4 hidden">
                    <div>
                        <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Pengaturan</p>
                        <h2 class="font-display text-2xl font-bold uppercase text-heading">Output Gambar</h2>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label for="p2j-format" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Format</label>
                            <select id="p2j-format" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                <option value="jpg" selected>JPG</option>
                                <option value="png">PNG</option>
                            </select>
                        </div>
                        <div>
                            <label for="p2j-dpi" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">DPI</label>
                            <select id="p2j-dpi" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                <option value="72">72</option>
                                <option value="150" selected>150</option>
                                <option value="300">300</option>
                            </select>
                        </div>
                        <div>
                            <label for="p2j-quality" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Kualitas JPG</label>
                            <select id="p2j-quality" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                <option value="0.8">0.80</option>
                                <option value="0.9" selected>0.90</option>
                                <option value="0.95">0.95</option>
                            </select>
                        </div>
                        <div>
                            <label for="p2j-range" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Range Halaman</label>
                            <input id="p2j-range" type="text" placeholder="contoh: 1-3,5" inputmode="numeric"
                                   class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                        </div>
                    </div>

                    <p class="text-[10px] text-subtext">Kosongkan range untuk semua halaman. Kualitas hanya berlaku untuk JPG.</p>

                    <div class="flex flex-wrap items-center gap-2 border-t border-slate-200 dark:border-slate-800 pt-4">
                        <button id="p2j-convert" type="button"
                                class="bg-[#0096c7] px-5 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0077b6] disabled:cursor-not-allowed disabled:opacity-40">
                            Konversi ke Gambar
                        </button>
                        <button id="p2j-clear" type="button"
                                class="border border-slate-300 dark:border-slate-700 px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40">
                            Bersihkan
                        </button>
                    </div>
                </section>

                <!-- Progress -->
                <section id="p2j-progress" class="editorial-card p-5 sm:p-6 space-y-3 hidden" role="status" aria-live="polite">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Mengonversi</p>
                        <p id="p2j-progress-text" class="text-[10px] font-mono uppercase tracking-widest text-subtext">0%</p>
                    </div>
                    <div id="p2j-progress-wrap" class="h-2 overflow-hidden bg-slate-200 dark:bg-slate-800" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="Progres konversi">
                        <div id="p2j-progress-bar" class="h-full bg-[#0096c7] transition-all" style="width: 0%"></div>
                    </div>
                </section>

                <!-- Results -->
                <section id="p2j-result" class="editorial-card p-5 sm:p-6 space-y-4 hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Hasil</p>
                            <h2 class="font-display text-2xl font-bold uppercase text-heading">Gambar PDF</h2>
                            <p id="p2j-result-summary" class="text-[11px] text-subtext mt-1"></p>
                        </div>
                        <button id="p2j-download-all" type="button" disabled
                                class="border border-[#10b981] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-[#10b981] transition-colors hover:bg-[#10b981] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                            Unduh ZIP
                        </button>
                    </div>

                    <div id="p2j-list" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3"></div>
                    <p id="p2j-export-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                </section>
            </div>

            <div class="mt-8 flex items-start gap-3 border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                <svg class="w-5 h-5 shrink-0 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                <p class="text-[11px] leading-relaxed text-subtext">
                    <strong class="text-heading">Privasi:</strong> PDF tidak pernah dikirim ke server. Render dan konversi berjalan sepenuhnya di browser kamu.
                </p>
            </div>
        </div>
    </div>
</x-layouts.app-public>
