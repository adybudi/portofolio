<x-layouts.app-public :settings="$settings">

    <section class="py-12 sm:py-16 border-b border-slate-200 dark:border-slate-800 bg-[#edeef1]/50 dark:bg-[#111622]/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('portfolio.index') }}" class="text-[10px] font-mono font-bold uppercase tracking-widest text-subtext hover:text-[#0096c7]">
                &larr; Kembali ke Portofolio
            </a>

            <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                <div class="lg:col-span-7 space-y-5">
                    <span class="text-xs font-bold uppercase tracking-[0.25em] text-[#0096c7]">{{ $portfolio->category }}</span>
                    <h1 class="font-display text-4xl sm:text-6xl font-extrabold uppercase text-heading tracking-tight leading-none">{{ $portfolio->title }}</h1>
                    <div class="accent-line"></div>
                    <p class="text-sm sm:text-base text-subtext leading-relaxed font-light whitespace-pre-line">{{ $portfolio->description }}</p>

                    @if($portfolio->tech_stack)
                        <div class="flex flex-wrap gap-2 pt-2">
                            @foreach(explode(',', $portfolio->tech_stack) as $tech)
                                <span class="px-2.5 py-1 border border-slate-300 dark:border-slate-700 text-[10px] font-mono font-bold uppercase text-subtext">{{ trim($tech) }}</span>
                            @endforeach
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-3 pt-4">
                        @if($portfolio->project_url)
                            <a href="{{ $portfolio->project_url }}" target="_blank" rel="noopener noreferrer" class="px-6 py-3 bg-[#0096c7] hover:bg-[#0077b6] text-white text-xs uppercase font-extrabold tracking-wider transition-all">
                                Lihat Proyek
                            </a>
                        @endif
                        <a href="{{ route('contact.index') }}" class="px-6 py-3 border border-slate-400 dark:border-slate-700 text-heading text-xs uppercase font-extrabold tracking-wider hover:bg-slate-200 dark:hover:bg-slate-800 transition-all">
                            Diskusi Proyek
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="aspect-[4/3] overflow-hidden border border-slate-300 dark:border-slate-800 bg-[#0b0f17] shadow-xl">
                        @if($portfolio->image_path)
                            <img src="{{ uploaded_asset($portfolio->image_path) }}" alt="{{ $portfolio->title }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full p-6 flex flex-col justify-between">
                                <span class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#48cae4]">{{ $portfolio->category }}</span>
                                <span class="font-display text-3xl font-bold uppercase leading-none text-white">{{ $portfolio->title }}</span>
                                <span class="text-[9px] font-mono font-bold uppercase tracking-[0.2em] text-slate-400">Case Study</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="editorial-card p-6 sm:p-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <span class="text-[10px] font-mono font-bold uppercase tracking-widest text-[#0096c7]">Butuh solusi serupa?</span>
                    <h2 class="mt-2 font-display text-2xl sm:text-3xl font-bold uppercase text-heading">Bangun sistem yang lebih rapi dan terukur.</h2>
                </div>
                <a href="{{ route('contact.index') }}" class="shrink-0 px-6 py-3 bg-heading text-white text-xs uppercase font-extrabold tracking-wider hover:bg-[#0096c7] transition-all">
                    Hubungi Saya
                </a>
            </div>
        </div>
    </section>

</x-layouts.app-public>
