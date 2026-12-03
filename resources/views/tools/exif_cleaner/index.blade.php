<x-layouts.app-public :settings="$settings">
    @push('scripts')
        @vite('resources/js/tools/index.js')
    @endpush

    <div class="py-16 sm:py-24 relative" data-tool="exif-cleaner">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-10 space-y-4">
                <a href="{{ route('tools.index') }}" class="inline-flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] hover:underline">
                    <span>&larr;</span>
                    <span>Semua Tools</span>
                </a>

                <div class="flex items-center gap-2 text-[10px] uppercase font-bold tracking-[0.25em] text-[#0096c7] dark:text-[#48cae4]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6l7-3z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4"/></svg>
                    <span>Privacy Tool</span>
                </div>

                <h1 class="font-display text-5xl sm:text-6xl font-extrabold text-heading uppercase tracking-tight leading-none">
                    EXIF CLEANER
                </h1>
                <div class="accent-line"></div>
                <p class="text-subtext text-sm leading-relaxed max-w-2xl">
                    Lihat metadata foto seperti kamera, tanggal, dan lokasi GPS, lalu hapus semuanya langsung di browser. Unduh foto bersih tanpa upload.
                </p>
            </div>

            <div class="space-y-5">
                <!-- Upload -->
                <section class="editorial-card p-5 sm:p-6 space-y-4">
                    <div id="exif-dropzone"
                         role="button"
                         tabindex="0"
                         aria-label="Pilih gambar untuk dibersihkan metadatanya"
                         class="tool-dropzone flex flex-col items-center justify-center gap-3 border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-[#0f1520]/60 px-6 py-10 text-center cursor-pointer transition-colors hover:border-[#0096c7] focus:outline-none focus:border-[#0096c7]">
                        <svg class="w-10 h-10 text-[#0096c7]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 6h16a1 1 0 011 1v10a1 1 0 01-1 1H4a1 1 0 01-1-1V7a1 1 0 011-1z"/></svg>
                        <p class="text-sm font-bold uppercase tracking-wider text-heading">Tarik &amp; lepas foto di sini</p>
                        <p class="text-[11px] text-subtext">JPG, PNG, WebP · maks 30 foto · 25 MB/file · total 300 MB</p>
                        <input id="exif-input" type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
                    </div>

                    <div id="exif-progress" class="hidden space-y-2" role="status" aria-live="polite">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Memproses</p>
                            <p id="exif-progress-text" class="text-[10px] font-mono uppercase tracking-widest text-subtext">0 / 0</p>
                        </div>
                        <div class="h-2 overflow-hidden bg-slate-200 dark:bg-slate-800">
                            <div id="exif-progress-bar" class="h-full bg-[#0096c7] transition-all" style="width: 0%"></div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                        <div class="sm:max-w-[220px] w-full">
                            <label for="exif-quality" class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Kualitas JPG/WebP</label>
                            <select id="exif-quality" class="input-theme w-full px-2 py-2 text-xs focus:border-[#0096c7] focus:outline-none">
                                <option value="0.90">0.90</option>
                                <option value="0.92" selected>0.92</option>
                                <option value="0.95">0.95</option>
                            </select>
                            <p class="mt-1 text-[10px] text-subtext">PNG tetap lossless.</p>
                        </div>
                        <p id="exif-summary" class="text-[11px] font-mono uppercase tracking-wider text-subtext">Belum ada foto.</p>
                    </div>

                    <p id="exif-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                </section>

                <!-- List -->
                <section id="exif-list-card" class="editorial-card p-5 sm:p-6 space-y-4 hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Daftar Foto</p>
                            <h2 class="font-display text-2xl font-bold uppercase text-heading">Metadata &amp; Hasil</h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button id="exif-clean" type="button"
                                    class="bg-[#0096c7] px-4 py-2 text-[10px] font-extrabold uppercase tracking-widest text-white transition-colors hover:bg-[#0077b6] disabled:cursor-not-allowed disabled:opacity-40">
                                Bersihkan Semua
                            </button>
                            <button id="exif-download-all" type="button" disabled
                                    class="border border-[#10b981] px-4 py-2 text-[10px] font-extrabold uppercase tracking-widest text-[#10b981] transition-colors hover:bg-[#10b981] hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                                Unduh ZIP
                            </button>
                            <button id="exif-clear" type="button"
                                    class="border border-slate-300 dark:border-slate-700 px-4 py-2 text-[10px] font-extrabold uppercase tracking-widest text-subtext transition-colors hover:border-rose-400 hover:text-rose-500 disabled:cursor-not-allowed disabled:opacity-40">
                                Hapus Semua
                            </button>
                        </div>
                    </div>

                    <ul id="exif-list" class="space-y-3"></ul>
                    <p id="exif-export-status" role="status" aria-live="polite" class="text-xs text-subtext"></p>
                </section>
            </div>

            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                    <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Yang Dihapus</p>
                    <ul class="mt-2 space-y-1 text-[11px] leading-relaxed text-subtext">
                        <li>• GPS / lokasi foto</li>
                        <li>• Merek &amp; model kamera</li>
                        <li>• Tanggal &amp; waktu pengambilan</li>
                        <li>• Software, copyright, dan orientation</li>
                    </ul>
                </div>
                <div class="border border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-[#0f1520]/60 p-4">
                    <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Catatan</p>
                    <p class="mt-2 text-[11px] leading-relaxed text-subtext">
                        Pembersihan dilakukan dengan re-encode gambar. Metadata hilang, tetapi kualitas bisa sedikit berubah tergantung format. Foto tetap diproses 100% di browser.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app-public>
