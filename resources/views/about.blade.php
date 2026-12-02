<x-layouts.app-public :settings="$settings">

    <section class="py-12 sm:py-16 border-b border-slate-200 dark:border-slate-800 bg-[#edeef1]/50 dark:bg-[#111622]/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <span class="text-xs font-bold uppercase tracking-[0.25em] text-[#0096c7]">Tentang Saya</span>
                    <h1 class="font-display text-4xl sm:text-6xl font-extrabold uppercase text-heading tracking-tight leading-none">
                        Ady Budisantika
                    </h1>
                    <div class="accent-line"></div>
                    <p class="text-sm sm:text-base text-subtext leading-relaxed font-light">
                        Software developer dan system architect yang berfokus pada pembangunan aplikasi web yang efisien, terukur, dan mudah dipelihara. Berpengalaman dalam Laravel, PHP, JavaScript, MySQL, dan perancangan sistem informasi.
                    </p>
                    <div class="flex flex-wrap gap-3 pt-2">
                        @if(!empty($settings['cv_file_path']))
                            <a href="{{ route('cv.download') }}" class="px-6 py-3 bg-[#0096c7] hover:bg-[#0077b6] text-white text-xs uppercase font-extrabold tracking-wider transition-all">
                                Unduh CV / Resume
                            </a>
                        @endif
                        <a href="{{ route('contact.index') }}" class="px-6 py-3 border border-slate-400 dark:border-slate-700 text-heading text-xs uppercase font-extrabold tracking-wider hover:bg-slate-200 dark:hover:bg-slate-800 transition-all">
                            Hubungi Saya
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="aspect-[4/5] max-w-md mx-auto overflow-hidden border border-slate-300 dark:border-slate-800 bg-[#0b0f17] shadow-xl">
                        <img src="{{ uploaded_asset($settings['hero_avatar']) }}" alt="Ady Budisantika" class="w-full h-full object-cover">
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if(!empty($skills))
        <section class="py-12 sm:py-16 border-b border-slate-200 dark:border-slate-800">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <span class="text-xs font-bold uppercase tracking-[0.25em] text-[#0096c7]">Keahlian</span>
                <h2 class="mt-3 font-display text-3xl font-bold uppercase text-heading">Tools &amp; Teknologi</h2>
                <div class="mt-6 flex flex-wrap gap-2">
                    @foreach($skills as $skill)
                        <span class="px-3 py-2 border border-slate-300 dark:border-slate-700 text-[10px] font-mono font-bold uppercase text-subtext">{{ $skill }}</span>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="py-12 sm:py-16 border-b border-slate-200 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <span class="text-xs font-bold uppercase tracking-[0.25em] text-[#0096c7]">Perjalanan Profesional</span>
            <h2 class="mt-3 font-display text-3xl font-bold uppercase text-heading">Pengalaman Kerja</h2>

            <div class="mt-8 space-y-6">
                @forelse($experiences as $index => $item)
                    <div class="editorial-card p-6 border-l-4 {{ $index === 0 ? 'border-l-[#0096c7]' : 'border-l-slate-400 dark:border-l-slate-700' }}">
                        <div class="flex flex-wrap justify-between items-start gap-3">
                            <div>
                                <h3 class="font-display text-2xl font-bold uppercase text-heading">{{ $item->title }}</h3>
                                <span class="text-xs font-bold text-[#0096c7] uppercase">{{ $item->company }}</span>
                            </div>
                            <span class="px-3 py-1 border border-slate-300 dark:border-slate-700 text-[10px] font-mono uppercase font-bold text-subtext">{{ $item->period }}</span>
                        </div>
                        @if($item->description)
                            <p class="mt-3 text-xs text-subtext leading-relaxed">{{ $item->description }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-subtext uppercase tracking-widest">Belum ada data pengalaman.</p>
                @endforelse
            </div>
        </div>
    </section>

</x-layouts.app-public>
