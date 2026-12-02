<x-layouts.app-public :settings="$settings">
    @push('scripts')
        @vite('resources/js/tools/index.js')
    @endpush

    @push('head')
        <style>
            @keyframes scanner-sweep {
                0% { top: 0; opacity: .35; }
                50% { opacity: 1; }
                100% { top: calc(100% - 2px); opacity: .35; }
            }
            .scanner-scanline {
                position: absolute;
                left: 0;
                right: 0;
                top: 0;
                height: 2px;
                background: linear-gradient(90deg, transparent, #22d3ee, transparent);
                box-shadow: 0 0 14px rgba(34, 211, 238, .9);
                animation: scanner-sweep 1.6s ease-in-out infinite alternate;
            }
            .scanner-thumb:focus-visible,
            .scanner-filter:focus-visible {
                outline: 2px solid #0096c7;
                outline-offset: 2px;
            }
            @media (prefers-reduced-motion: reduce) {
                .scanner-scanline {
                    display: none;
                }
            }
        </style>
    @endpush

    <div class="py-16 sm:py-24 relative" data-tool="scanner">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-10 space-y-4">
                <a href="{{ route('tools.index') }}" class="inline-flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] hover:underline">
                    <span>&larr;</span>
                    <span>Semua Tools</span>
                </a>

                <div class="flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] dark:text-[#48cae4]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h2l1-2h8l1 2h2a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3" stroke-width="2"/></svg>
                    <span>Scan Tool</span>
                </div>

                <h1 class="font-display text-5xl sm:text-6xl font-extrabold text-heading uppercase tracking-tight leading-none">
                    SCANNER
                </h1>
                <div class="accent-line"></div>
                <p class="text-subtext text-sm leading-relaxed max-w-2xl">
                    Ubah foto dokumen menjadi hasil scan yang rapi. Pilih mode single atau multi-halaman, terapkan filter ala CamScanner, lalu unduh atau cetak PDF. Semua gambar diproses di browser.
                </p>
            </div>

            <div class="space-y-6">
                <!-- Step 1: mode picker -->
                <section id="scanner-mode-picker" class="editorial-card p-6 sm:p-8 space-y-6">
                    <div>
                        <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 1</p>
                        <h2 class="font-display text-2xl sm:text-3xl font-bold uppercase text-heading">Pilih Mode Scan</h2>
                        <p class="text-[11px] text-subtext mt-1">Tentukan dulu mau scan satu halaman atau banyak halaman.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <button id="scanner-mode-single" type="button"
                                class="group border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 p-6 text-left transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40">
                            <div class="flex items-start justify-between gap-4">
                                <div class="w-12 h-12 bg-[#0096c7]/10 border border-[#0096c7]/30 flex items-center justify-center">
                                    <svg class="w-6 h-6 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M7 3h7l4 4v14a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M13 3v5h5"/></svg>
                                </div>
                                <span class="text-[10px] font-mono uppercase tracking-widest text-subtext">01</span>
                            </div>
                            <h3 class="mt-5 font-display text-2xl font-bold uppercase text-heading">Single Scan</h3>
                            <p class="mt-1 text-[11px] leading-relaxed text-subtext">Untuk 1 halaman. Cocok untuk KTP, surat, atau nota tunggal.</p>
                            <span class="mt-4 inline-flex items-center gap-2 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7]">
                                Pilih mode <span>&rarr;</span>
                            </span>
                        </button>

                        <button id="scanner-mode-batch" type="button"
                                class="group border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 p-6 text-left transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40">
                            <div class="flex items-start justify-between gap-4">
                                <div class="w-12 h-12 bg-[#0096c7]/10 border border-[#0096c7]/30 flex items-center justify-center">
                                    <svg class="w-6 h-6 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 7h10v14H4z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M8 4h10v14"/></svg>
                                </div>
                                <span class="text-[10px] font-mono uppercase tracking-widest text-subtext">02</span>
                            </div>
                            <h3 class="mt-5 font-display text-2xl font-bold uppercase text-heading">Batch Scan</h3>
                            <p class="mt-1 text-[11px] leading-relaxed text-subtext">Untuk banyak halaman. Urutan halaman bisa diatur setelah scan.</p>
                            <span class="mt-4 inline-flex items-center gap-2 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7]">
                                Pilih mode <span>&rarr;</span>
                            </span>
                        </button>
                    </div>
                </section>

                <!-- Step 2: upload -->
                <section id="scanner-upload-panel" class="editorial-card p-6 sm:p-8 space-y-5 hidden">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 2</p>
                            <h2 id="scanner-upload-title" class="font-display text-2xl font-bold uppercase text-heading">BATCH SCAN</h2>
                            <p id="scanner-upload-hint" class="text-[11px] text-subtext mt-1">Pilih gambar dokumen yang ingin dipindai.</p>
                        </div>
                        <button id="scanner-change-mode" type="button"
                                class="border border-slate-300 dark:border-slate-700 px-4 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40">
                            Ganti Mode
                        </button>
                    </div>

                    <div id="scanner-dropzone"
                         role="button"
                         tabindex="0"
                         aria-label="Pilih gambar dokumen untuk dipindai"
                         class="tool-dropzone group flex flex-col items-center justify-center gap-3 border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 px-6 py-12 text-center cursor-pointer transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                        <svg class="w-12 h-12 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h2l1-2h8l1 2h2a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3" stroke-width="1.5"/></svg>
                        <p class="text-sm font-bold uppercase tracking-wider text-heading">Tarik &amp; lepas gambar di sini</p>
                        <p id="scanner-dropzone-hint" class="text-[11px] text-subtext">JPG, PNG, atau WebP · maks 25 MB per file</p>
                        <input id="scanner-input" type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <p id="scanner-upload-summary" class="text-[11px] font-mono uppercase tracking-wider text-subtext">Belum ada gambar.</p>
                        <div class="flex flex-wrap items-center gap-2">
                            <button id="scanner-camera-button" type="button"
                                    class="inline-flex items-center gap-2 border border-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h2l1-2h8l1 2h2a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3" stroke-width="2"/></svg>
                                Ambil Foto
                            </button>
                            <input id="scanner-camera-input" type="file" accept="image/*" capture="environment" class="sr-only">
                        </div>
                    </div>

                    <p id="scanner-upload-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                </section>

                <!-- Step 3: scanning loader -->
                <section id="scanner-loader" class="editorial-card p-6 sm:p-8 hidden" role="status" aria-live="polite">
                    <div class="grid grid-cols-1 sm:grid-cols-[190px_1fr] gap-6 items-center">
                        <div class="relative h-44 overflow-hidden border border-slate-300 dark:border-slate-700 bg-[#0b0f17]">
                            <img id="scanner-loader-thumb" alt="" class="h-full w-full object-contain">
                            <div class="scanner-scanline"></div>
                        </div>
                        <div class="space-y-3">
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Memindai Dokumen</p>
                            <h2 id="scanner-loader-title" class="font-display text-xl sm:text-2xl font-bold uppercase text-heading">Memindai halaman 1...</h2>
                            <p id="scanner-loader-detail" class="text-[11px] text-subtext">Menyiapkan gambar...</p>
                            <div id="scanner-loader-bar-wrap" class="h-2 overflow-hidden bg-slate-200 dark:bg-slate-800" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="Progres scan">
                                <div id="scanner-loader-bar" class="h-full bg-[#0096c7] transition-all" style="width: 0%"></div>
                            </div>
                            <p id="scanner-loader-progress" class="text-[10px] font-mono uppercase tracking-widest text-subtext">0%</p>
                        </div>
                    </div>
                </section>

                <!-- Step 4: workspace -->
                <section id="scanner-workspace" class="hidden grid grid-cols-1 xl:grid-cols-12 gap-6">
                    <div class="xl:col-span-8 space-y-4">
                        <div class="editorial-card p-4 sm:p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Hasil Scan</p>
                                    <p id="scanner-page-label" class="text-sm font-bold text-heading">Belum ada halaman</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span id="scanner-page-count" class="text-[10px] font-mono uppercase tracking-widest text-subtext"></span>
                                    <button id="scanner-zoom-button" type="button" disabled
                                            class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40">
                                        Perbesar
                                    </button>
                                </div>
                            </div>

                            <div class="flex min-h-[320px] items-center justify-center overflow-hidden border border-slate-200 dark:border-slate-800 bg-[#0b0f17] p-2">
                                <canvas id="scanner-viewer-canvas" role="button" tabindex="0" aria-label="Pratinjau hasil scan, klik untuk memperbesar" class="block max-h-[70vh] w-auto max-w-full cursor-zoom-in"></canvas>
                            </div>
                        </div>

                        <div class="editorial-card p-4 sm:p-5 space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <button id="scanner-rotate-left" type="button" disabled
                                        class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40">
                                    &larr; Putar
                                </button>
                                <button id="scanner-rotate-right" type="button" disabled
                                        class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40">
                                    Putar &rarr;
                                </button>
                                <button id="scanner-move-left" type="button" disabled
                                        class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40">
                                    Geser Kiri
                                </button>
                                <button id="scanner-move-right" type="button" disabled
                                        class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40">
                                    Geser Kanan
                                </button>
                                <button id="scanner-delete-page" type="button" disabled
                                        class="border border-rose-300 dark:border-rose-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-rose-600 dark:text-rose-400 transition-colors hover:bg-rose-500 hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                                    Hapus Halaman
                                </button>
                                <span class="flex-1"></span>
                                <button id="scanner-add-pages" type="button"
                                        class="border border-[#0096c7] px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                                    Tambah Halaman
                                </button>
                                <button id="scanner-reset" type="button"
                                        class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-rose-400 hover:text-rose-500 disabled:cursor-not-allowed disabled:opacity-40">
                                    Reset
                                </button>
                            </div>
                            <p id="scanner-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                        </div>
                    </div>

                    <aside class="xl:col-span-4 space-y-4">
                        <div class="editorial-card p-5 space-y-4">
                            <div>
                                <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Filter Scan</p>
                                <h2 class="font-display text-xl font-bold uppercase text-heading">Pilih Tampilan</h2>
                            </div>
                            <div id="scanner-filter-bar" class="grid grid-cols-4 gap-2"></div>
                            <button id="scanner-apply-all" type="button" disabled
                                    class="w-full border border-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                                Terapkan ke Semua Halaman
                            </button>
                        </div>

                        <div id="scanner-pages-card" class="editorial-card p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Halaman</p>
                                    <h2 class="font-display text-xl font-bold uppercase text-heading">Urutan Scan</h2>
                                </div>
                                <span id="scanner-strip-count" class="text-[10px] font-mono uppercase tracking-widest text-subtext"></span>
                            </div>
                            <div id="scanner-page-strip" class="flex gap-2 overflow-x-auto pb-2"></div>
                            <button id="scanner-add-pages-card" type="button"
                                    class="flex w-full items-center justify-center gap-2 border-2 border-dashed border-slate-300 dark:border-slate-700 px-3 py-3 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7] disabled:cursor-not-allowed disabled:opacity-40">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14"/></svg>
                                Tambah Gambar
                            </button>
                        </div>

                        <div class="editorial-card p-5 space-y-4">
                            <div>
                                <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Ekspor</p>
                                <h2 class="font-display text-xl font-bold uppercase text-heading">PDF</h2>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="scanner-paper-size" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Kertas</label>
                                    <select id="scanner-paper-size" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                        <option value="a4">A4</option>
                                        <option value="letter">Letter</option>
                                        <option value="legal">Legal</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="scanner-margin" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Margin</label>
                                    <select id="scanner-margin" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                        <option value="0">0 mm</option>
                                        <option value="10" selected>10 mm</option>
                                        <option value="20">20 mm</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="scanner-quality" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Kualitas</label>
                                    <select id="scanner-quality" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                        <option value="high" selected>Tinggi (JPEG 0.92)</option>
                                        <option value="small">Kecil (JPEG 0.80)</option>
                                        <option value="lossless">Lossless (PNG)</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="scanner-orientation" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Orientasi</label>
                                    <select id="scanner-orientation" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                        <option value="auto" selected>Otomatis</option>
                                        <option value="portrait">Portrait</option>
                                        <option value="landscape">Landscape</option>
                                    </select>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <button id="scanner-download-pdf" type="button" disabled
                                        class="w-full bg-[#10b981] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0d9668] disabled:cursor-not-allowed disabled:opacity-40">
                                    Unduh PDF
                                </button>
                                <button id="scanner-print-pdf" type="button" disabled
                                        class="w-full border border-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                                    Cetak PDF
                                </button>
                            </div>

                            <p id="scanner-export-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                        </div>
                    </aside>
                </section>
            </div>

            <div class="mt-8 flex items-start gap-3 border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                <svg class="w-5 h-5 shrink-0 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                <p class="text-[11px] leading-relaxed text-subtext">
                    <strong class="text-heading">Privasi:</strong> gambar tidak pernah dikirim ke server. Scan, filter, dan pembuatan PDF diproses sepenuhnya di browser kamu.
                </p>
            </div>
        </div>

        <div id="scanner-zoom-modal" class="fixed inset-0 z-[60] hidden bg-black/85 p-4 sm:p-8" role="dialog" aria-modal="true" aria-label="Pratinjau hasil scan">
            <button id="scanner-zoom-close" type="button"
                    class="absolute right-4 top-4 z-10 flex h-11 w-11 items-center justify-center border border-white/30 bg-black/60 text-2xl text-white transition-colors hover:bg-black/80"
                    aria-label="Tutup pratinjau">
                &times;
            </button>
            <div class="flex h-full w-full items-center justify-center">
                <img id="scanner-zoom-image" alt="Pratinjau hasil scan" class="max-h-full max-w-full object-contain">
            </div>
        </div>
    </div>
</x-layouts.app-public>
