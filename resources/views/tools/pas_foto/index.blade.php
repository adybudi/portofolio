<x-layouts.app-public :settings="$settings">
    @push('scripts')
        @vite('resources/js/tools/index.js')
    @endpush

    @push('head')
        <style>
            #pf-crop-host {
                max-height: 480px;
                background: #0b0f17;
                overflow: hidden;
            }
            #pf-crop-host img {
                display: block;
                max-width: 100%;
            }
            .pf-face-guide {
                position: absolute;
                inset: 0;
                z-index: 4;
                pointer-events: none;
            }
            .pf-face-guide__head {
                position: absolute;
                left: 50%;
                top: 5%;
                width: 64%;
                height: 55%;
                transform: translateX(-50%);
                border: 2px dashed rgba(34, 211, 238, .95);
                border-radius: 50%;
                box-shadow: 0 0 0 1px rgba(0, 0, 0, .18);
            }
            .pf-face-guide__eyes {
                position: absolute;
                left: 10%;
                right: 10%;
                top: 38%;
                border-top: 1px dashed rgba(34, 211, 238, .95);
            }
            .pf-face-guide__chin {
                position: absolute;
                left: 22%;
                right: 22%;
                bottom: 8%;
                border-top: 1px dashed rgba(34, 211, 238, .55);
            }
        </style>
    @endpush

    <div class="py-16 sm:py-24 relative" data-tool="pas-foto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-10 space-y-4">
                <a href="{{ route('tools.index') }}" class="inline-flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] hover:underline">
                    <span>&larr;</span>
                    <span>Semua Tools</span>
                </a>

                <div class="flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] dark:text-[#48cae4]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16M4 12h16M4 17h10"/></svg>
                    <span>Image Tool</span>
                </div>

                <h1 class="font-display text-5xl sm:text-6xl font-extrabold text-heading uppercase tracking-tight leading-none">
                    PAS FOTO MAKER
                </h1>
                <div class="accent-line"></div>
                <p class="text-subtext text-sm leading-relaxed max-w-2xl">
                    Buat pas foto 2×3, 3×4, dan 4×6 dari foto biasa. Crop dengan panduan wajah, unduh JPG 300 DPI, lalu cetak lembar A4 atau 4R siap pakai. Semua diproses di browser.
                </p>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                <div class="xl:col-span-8 space-y-4">
                    <!-- Step 1: size -->
                    <section class="editorial-card p-5 sm:p-6 space-y-4">
                        <div>
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 1</p>
                            <h2 class="font-display text-2xl font-bold uppercase text-heading">Pilih Ukuran Foto</h2>
                            <p class="text-[11px] text-subtext mt-1">Ukuran menentukan rasio crop dan resolusi output 300 DPI.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <button id="pf-size-2x3" type="button" data-size="2x3"
                                    class="pf-size-button border-2 border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 p-4 text-left transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                                <span class="block text-[10px] font-mono uppercase tracking-widest text-subtext">2 × 3 cm</span>
                                <span class="mt-2 block font-display text-xl font-bold uppercase text-heading">Pas Foto Kecil</span>
                                <span class="mt-1 block text-[10px] text-subtext">236 × 354 px</span>
                            </button>
                            <button id="pf-size-3x4" type="button" data-size="3x4"
                                    class="pf-size-button border-2 border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 p-4 text-left transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                                <span class="block text-[10px] font-mono uppercase tracking-widest text-subtext">3 × 4 cm</span>
                                <span class="mt-2 block font-display text-xl font-bold uppercase text-heading">Pas Foto Standar</span>
                                <span class="mt-1 block text-[10px] text-subtext">354 × 472 px</span>
                            </button>
                            <button id="pf-size-4x6" type="button" data-size="4x6"
                                    class="pf-size-button border-2 border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 p-4 text-left transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                                <span class="block text-[10px] font-mono uppercase tracking-widest text-subtext">4 × 6 cm</span>
                                <span class="mt-2 block font-display text-xl font-bold uppercase text-heading">Pas Foto Besar</span>
                                <span class="mt-1 block text-[10px] text-subtext">472 × 709 px</span>
                            </button>
                        </div>
                    </section>

                    <!-- Step 2: upload -->
                    <section class="editorial-card p-5 sm:p-6 space-y-4">
                        <div>
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 2</p>
                            <h2 class="font-display text-2xl font-bold uppercase text-heading">Upload Foto</h2>
                            <p class="text-[11px] text-subtext mt-1">Gunakan foto dengan wajah terlihat jelas dan latar polos.</p>
                        </div>

                        <div id="pf-dropzone"
                             role="button"
                             tabindex="0"
                             aria-label="Pilih foto untuk pas foto"
                             class="tool-dropzone flex flex-col items-center justify-center gap-3 border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 px-6 py-10 text-center cursor-pointer transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                            <svg class="w-10 h-10 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 6h16a1 1 0 011 1v10a1 1 0 01-1 1H4a1 1 0 01-1-1V7a1 1 0 011-1z"/></svg>
                            <p class="text-sm font-bold uppercase tracking-wider text-heading">Tarik &amp; lepas foto di sini</p>
                            <p class="text-[11px] text-subtext">JPG, PNG, atau WebP · maks 15 MB</p>
                            <input id="pf-input" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </div>
                        <p id="pf-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                    </section>

                    <!-- Step 3: crop -->
                    <section id="pf-editor" class="editorial-card p-5 sm:p-6 space-y-4 hidden">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 3</p>
                                <h2 class="font-display text-2xl font-bold uppercase text-heading">Atur Crop</h2>
                                <p class="text-[11px] text-subtext mt-1">Geser dan zoom foto. Gunakan panduan wajah agar posisi pas.</p>
                            </div>
                            <label class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-widest text-subtext cursor-pointer">
                                <input id="pf-guide-toggle" type="checkbox" checked class="checkbox checkbox-primary checkbox-sm">
                                Panduan wajah
                            </label>
                        </div>

                        <div id="pf-crop-host" class="border border-slate-300 dark:border-slate-700">
                            <img id="pf-crop-image" alt="Preview foto yang akan di-crop">
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button id="pf-rotate-left" type="button"
                                    class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7]">
                                &larr; Putar
                            </button>
                            <button id="pf-rotate-right" type="button"
                                    class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7]">
                                Putar &rarr;
                            </button>
                            <button id="pf-zoom-out" type="button" aria-label="Zoom out"
                                    class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7]">
                                − Zoom
                            </button>
                            <button id="pf-zoom-in" type="button" aria-label="Zoom in"
                                    class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-[#0096c7] hover:text-[#0096c7]">
                                + Zoom
                            </button>
                            <span class="flex-1"></span>
                            <button id="pf-apply" type="button"
                                    class="bg-[#0096c7] px-5 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0077b6] disabled:cursor-not-allowed disabled:opacity-40">
                                Gunakan Foto
                            </button>
                        </div>
                    </section>

                    <!-- Step 4: result -->
                    <section id="pf-result" class="editorial-card p-5 sm:p-6 space-y-5 hidden">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Langkah 4</p>
                                <h2 class="font-display text-2xl font-bold uppercase text-heading">Hasil Pas Foto</h2>
                                <p id="pf-result-info" class="text-[11px] text-subtext mt-1"></p>
                            </div>
                            <button id="pf-reset" type="button"
                                    class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-rose-400 hover:text-rose-500">
                                Mulai Ulang
                            </button>
                        </div>

                        <div class="flex justify-center border border-slate-200 dark:border-slate-800 bg-[#0b0f17] p-4">
                            <img id="pf-result-image" alt="Hasil pas foto" class="max-h-[420px] max-w-full object-contain">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 border-t border-slate-200 dark:border-slate-800 pt-4">
                            <div>
                                <label for="pf-paper" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Kertas Cetak</label>
                                <select id="pf-paper" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                    <option value="a4" selected>A4</option>
                                    <option value="4r">4R (4×6 inci)</option>
                                </select>
                            </div>
                            <div>
                                <label for="pf-count" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Foto per Lembar</label>
                                <select id="pf-count" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                    <option value="4">4 foto</option>
                                    <option value="8" selected>8 foto</option>
                                    <option value="12">12 foto</option>
                                </select>
                            </div>
                            <div class="flex items-end">
                                <label class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-widest text-subtext cursor-pointer">
                                    <input id="pf-cut-lines" type="checkbox" checked class="checkbox checkbox-primary checkbox-sm">
                                    Garis potong
                                </label>
                            </div>
                        </div>

                        <p id="pf-sheet-info" class="text-[10px] text-subtext"></p>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                            <button id="pf-download-jpg" type="button" disabled
                                    class="flex-1 border border-[#10b981] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-[#10b981] transition-colors hover:bg-[#10b981] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                                Unduh JPG
                            </button>
                            <button id="pf-download-pdf" type="button" disabled
                                    class="flex-1 bg-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0077b6] disabled:cursor-not-allowed disabled:opacity-40">
                                Unduh Lembar PDF
                            </button>
                            <button id="pf-print" type="button" disabled
                                    class="flex-1 border border-[#0096c7] px-4 py-3 text-[10px] font-extrabold uppercase tracking-widest text-[#0096c7] transition-colors hover:bg-[#0096c7] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                                Cetak Lembar
                            </button>
                        </div>
                        <p id="pf-export-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                    </section>
                </div>

                <aside class="xl:col-span-4 space-y-4">
                    <div class="editorial-card p-5 space-y-3">
                        <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Ukuran Terpilih</p>
                        <h2 id="pf-size-info" class="font-display text-2xl font-bold uppercase text-heading">3 × 4 CM</h2>
                        <div class="space-y-2 text-[11px] leading-relaxed text-subtext">
                            <p><strong class="text-heading">Output:</strong> JPG 300 DPI siap cetak.</p>
                            <p><strong class="text-heading">Lembar:</strong> A4 atau 4R dengan layout otomatis.</p>
                            <p><strong class="text-heading">Panduan:</strong> garis kepala, mata, dan dagu membantu posisi wajah.</p>
                        </div>
                    </div>

                    <div class="editorial-card p-5 space-y-3">
                        <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Tips Foto</p>
                        <ul class="space-y-2 text-[11px] leading-relaxed text-subtext">
                            <li>• Gunakan latar polos dan pencahayaan rata.</li>
                            <li>• Wajah menghadap kamera, tanpa aksesori menutupi.</li>
                            <li>• Foto minimal 600 px agar hasil cetak tajam.</li>
                            <li>• Untuk tanda tangan/stempel, gunakan tool Set Image On PDF.</li>
                        </ul>
                    </div>

                    <div class="flex items-start gap-3 border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                        <svg class="w-5 h-5 shrink-0 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <p class="text-[11px] leading-relaxed text-subtext">
                            <strong class="text-heading">Privasi:</strong> foto tidak pernah dikirim ke server. Crop dan PDF diproses sepenuhnya di browser kamu.
                        </p>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</x-layouts.app-public>
