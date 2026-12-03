<x-layouts.app-public :settings="$settings">
    @push('scripts')
        @vite('resources/js/tools/index.js')
    @endpush

    @push('head')
        <style>
            .qr-tab {
                border: 1px solid #cbd5e1;
                color: #64748b;
                background: transparent;
                transition: color .2s ease, border-color .2s ease, background-color .2s ease;
            }
            html[data-theme="dark"] .qr-tab,
            html.dark .qr-tab {
                border-color: #1f293d;
                color: #94a3b8;
            }
            .qr-tab[aria-selected="true"] {
                border-color: #0096c7;
                color: #0096c7;
                background: rgba(0, 150, 199, .08);
            }
            #qr-canvas {
                image-rendering: pixelated;
            }
            #qr-result-text {
                white-space: pre-wrap;
                word-break: break-word;
            }
        </style>
    @endpush

    <div class="py-16 sm:py-24 relative" data-tool="qr-code">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-10 space-y-4">
                <a href="{{ route('tools.index') }}" class="inline-flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] hover:underline">
                    <span>&larr;</span>
                    <span>Semua Tools</span>
                </a>

                <div class="flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] dark:text-[#48cae4]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 14h2v2h-2v-2zm4 0h2v2h-2v-2zm-4 4h2v2h-2v-2zm4 0h2v2h-2v-2z"/></svg>
                    <span>Utility Tool</span>
                </div>

                <h1 class="font-display text-5xl sm:text-6xl font-extrabold text-heading uppercase tracking-tight leading-none">
                    QR CODE
                </h1>
                <div class="accent-line"></div>
                <p class="text-subtext text-sm leading-relaxed max-w-2xl">
                    Buat QR code dari teks atau URL, lalu unduh sebagai PNG atau SVG. Atau upload gambar QR untuk membaca isinya. Semua diproses di browser.
                </p>
            </div>

            <div class="editorial-card p-2 sm:p-3">
                <div class="grid grid-cols-2 gap-2" role="tablist" aria-label="Mode QR">
                    <button id="qr-tab-generate" type="button" role="tab" aria-selected="true" aria-controls="qr-panel-generate"
                            class="qr-tab px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest">
                        Generator
                    </button>
                    <button id="qr-tab-read" type="button" role="tab" aria-selected="false" aria-controls="qr-panel-read"
                            class="qr-tab px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest">
                        Reader
                    </button>
                </div>
            </div>

            <!-- Generator -->
            <div id="qr-panel-generate" role="tabpanel" aria-labelledby="qr-tab-generate" class="mt-6 grid grid-cols-1 xl:grid-cols-12 gap-6">
                <div class="xl:col-span-7 space-y-4">
                    <div class="editorial-card p-5 sm:p-6 space-y-4">
                        <div>
                            <label for="qr-text" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Teks atau URL</label>
                            <textarea id="qr-text" rows="5" placeholder="https://example.com atau teks apa saja..."
                                      class="input-theme w-full px-3 py-2 text-sm focus:border-[#0096c7] focus:outline-none"></textarea>
                            <div class="mt-1 flex items-center justify-between gap-3">
                                <p class="text-[10px] text-subtext">Maksimal 2.000 karakter.</p>
                                <span id="qr-count" class="text-[10px] font-mono uppercase tracking-widest text-subtext">0 / 2000</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 border-t border-slate-200 dark:border-slate-800 pt-4">
                            <div>
                                <label for="qr-size" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Ukuran</label>
                                <select id="qr-size" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                    <option value="256">256 px</option>
                                    <option value="512" selected>512 px</option>
                                    <option value="1024">1024 px</option>
                                </select>
                            </div>
                            <div>
                                <label for="qr-ecc" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Error Correction</label>
                                <select id="qr-ecc" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                    <option value="L">L — 7%</option>
                                    <option value="M" selected>M — 15%</option>
                                    <option value="Q">Q — 25%</option>
                                    <option value="H">H — 30%</option>
                                </select>
                            </div>
                            <div>
                                <label for="qr-margin" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Margin</label>
                                <select id="qr-margin" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                    <option value="0">0</option>
                                    <option value="1">1</option>
                                    <option value="2" selected>2 (disarankan)</option>
                                    <option value="3">3</option>
                                    <option value="4">4</option>
                                </select>
                            </div>
                            <div>
                                <label for="qr-fg" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Warna QR</label>
                                <input id="qr-fg" type="color" value="#000000" class="h-10 w-full cursor-pointer border border-slate-300 bg-transparent p-1 dark:border-slate-700">
                            </div>
                            <div>
                                <label for="qr-bg" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Latar</label>
                                <input id="qr-bg" type="color" value="#ffffff" class="h-10 w-full cursor-pointer border border-slate-300 bg-transparent p-1 dark:border-slate-700">
                            </div>
                            <div class="flex items-end">
                                <button id="qr-reset" type="button"
                                        class="w-full border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7]">
                                    Reset
                                </button>
                            </div>
                        </div>

                        <p id="qr-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                    </div>

                    <div class="border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                        <p class="text-[11px] leading-relaxed text-subtext">
                            <strong class="text-heading">Tips:</strong> gunakan margin minimal 2 modul dan kontras gelap-terang yang cukup. QR dengan warna terlalu mirip bisa gagal dipindai.
                        </p>
                    </div>
                </div>

                <div class="xl:col-span-5">
                    <div class="editorial-card p-5 sm:p-6 space-y-4">
                        <div>
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Preview</p>
                            <h2 class="font-display text-xl font-bold uppercase text-heading">QR Code</h2>
                        </div>

                        <div class="flex min-h-[300px] items-center justify-center border border-slate-200 dark:border-slate-800 bg-white p-4">
                            <canvas id="qr-canvas" class="h-auto max-w-full hidden" aria-label="Preview QR code"></canvas>
                            <p id="qr-placeholder" class="text-center text-[11px] uppercase tracking-widest text-slate-400">
                                QR akan muncul di sini
                            </p>
                        </div>

                        <div class="space-y-2">
                            <button id="qr-download-png" type="button" disabled
                                    class="w-full bg-[#10b981] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0d9668] disabled:cursor-not-allowed disabled:opacity-40">
                                Unduh PNG
                            </button>
                            <button id="qr-download-svg" type="button" disabled
                                    class="w-full border border-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                                Unduh SVG
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reader -->
            <div id="qr-panel-read" role="tabpanel" aria-labelledby="qr-tab-read" class="mt-6 grid grid-cols-1 xl:grid-cols-12 gap-6 hidden">
                <div class="xl:col-span-7 space-y-4">
                    <div class="editorial-card p-5 sm:p-6 space-y-4">
                        <div>
                            <h2 class="font-display text-2xl font-bold uppercase text-heading">Scan QR dari Gambar</h2>
                            <p class="text-[11px] text-subtext mt-1">Upload screenshot atau foto yang berisi QR code.</p>
                        </div>

                        <div id="qr-scan-dropzone"
                             role="button"
                             tabindex="0"
                             aria-label="Pilih gambar QR untuk dibaca"
                             class="tool-dropzone flex flex-col items-center justify-center gap-3 border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 px-6 py-10 text-center cursor-pointer transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                            <svg class="w-10 h-10 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14 14h2v2h-2v-2zm4 0h2v2h-2v-2zm-4 4h2v2h-2v-2zm4 0h2v2h-2v-2z"/></svg>
                            <p class="text-sm font-bold uppercase tracking-wider text-heading">Tarik &amp; lepas gambar QR</p>
                            <p class="text-[11px] text-subtext">PNG, JPG, atau WebP · maks 10 MB</p>
                            <input id="qr-scan-input" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only">
                        </div>

                        <div id="qr-scan-preview-wrap" class="hidden">
                            <img id="qr-scan-preview" alt="Gambar QR yang diupload" class="mx-auto max-h-[260px] max-w-full border border-slate-200 object-contain dark:border-slate-800">
                        </div>

                        <p id="qr-scan-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                    </div>

                    <div id="qr-result" class="editorial-card p-5 sm:p-6 space-y-4 hidden">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Hasil</p>
                                <h2 class="font-display text-xl font-bold uppercase text-heading">Isi QR Code</h2>
                                <p id="qr-result-type" class="text-[11px] text-subtext mt-1"></p>
                            </div>
                            <button id="qr-scan-reset" type="button"
                                    class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-rose-400 hover:text-rose-500">
                                Hapus
                            </button>
                        </div>

                        <p id="qr-result-host" class="hidden text-[11px] font-mono text-subtext"></p>

                        <pre id="qr-result-text" class="max-h-[260px] overflow-auto border border-slate-200 bg-slate-50 p-3 text-xs text-heading dark:border-slate-800 dark:bg-[#0b0f17]"></pre>

                        <div class="flex flex-col sm:flex-row gap-2">
                            <button id="qr-copy" type="button"
                                    class="flex-1 border border-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white">
                                Copy Teks
                            </button>
                            <button id="qr-open-link" type="button"
                                    class="hidden flex-1 bg-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0077b6]">
                                Buka Link
                            </button>
                        </div>
                    </div>
                </div>

                <aside class="xl:col-span-5 space-y-4">
                    <div class="editorial-card p-5 space-y-3">
                        <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Cara Pakai</p>
                        <ul class="space-y-2 text-[11px] leading-relaxed text-subtext">
                            <li>1. Screenshot atau simpan gambar yang berisi QR.</li>
                            <li>2. Upload di area Reader.</li>
                            <li>3. Hasil muncul sebagai teks yang bisa dicopy.</li>
                            <li>4. Jika hasil berupa URL, domain ditampilkan sebelum dibuka.</li>
                        </ul>
                    </div>

                    <div class="flex items-start gap-3 border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                        <svg class="w-5 h-5 shrink-0 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <p class="text-[11px] leading-relaxed text-subtext">
                            <strong class="text-heading">Privasi:</strong> gambar dan teks tidak pernah dikirim ke server. Generator dan reader berjalan sepenuhnya di browser.
                        </p>
                    </div>

                    <div class="border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                        <p class="text-[11px] leading-relaxed text-subtext">
                            <strong class="text-heading">Keamanan:</strong> isi QR diperlakukan sebagai teks. Link tidak dibuka otomatis dan skema berbahaya seperti <code class="font-mono">javascript:</code> tidak dijalankan.
                        </p>
                    </div>
                </aside>
            </div>

            <!-- FAQ -->
            <section class="mt-10 space-y-3">
                <h2 class="font-display text-2xl font-bold uppercase text-heading">Pertanyaan Umum</h2>
                <details class="editorial-card p-4">
                    <summary class="cursor-pointer text-sm font-bold text-heading">Bagaimana cara scan QR dari screenshot?</summary>
                    <p class="mt-2 text-[11px] leading-relaxed text-subtext">Buka tab Reader, lalu upload screenshot yang berisi QR. Hasilnya akan muncul sebagai teks yang bisa dicopy.</p>
                </details>
                <details class="editorial-card p-4">
                    <summary class="cursor-pointer text-sm font-bold text-heading">Apakah gambar atau teks diupload ke server?</summary>
                    <p class="mt-2 text-[11px] leading-relaxed text-subtext">Tidak. Generator dan reader berjalan sepenuhnya di browser, tanpa upload dan tanpa penyimpanan di server.</p>
                </details>
                <details class="editorial-card p-4">
                    <summary class="cursor-pointer text-sm font-bold text-heading">Format unduhan apa saja yang tersedia?</summary>
                    <p class="mt-2 text-[11px] leading-relaxed text-subtext">QR dapat diunduh sebagai PNG (siap pakai) atau SVG (vektor, bisa diperbesar tanpa pecah).</p>
                </details>
            </section>
        </div>
    </div>
</x-layouts.app-public>
