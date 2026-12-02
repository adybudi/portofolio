<x-layouts.app-public :settings="$settings">

    <section class="py-12 sm:py-16 border-b border-slate-200 dark:border-slate-800 bg-[#edeef1]/50 dark:bg-[#111622]/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('services.index') }}" class="text-[10px] font-mono font-bold uppercase tracking-widest text-subtext hover:text-[#0096c7]">
                &larr; Kembali ke Jasa &amp; Layanan
            </a>

            <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                <div class="lg:col-span-7 space-y-5">
                    <span class="text-xs font-bold uppercase tracking-[0.25em] text-[#0096c7]">Jasa &amp; Layanan</span>
                    <h1 class="font-display text-4xl sm:text-6xl font-extrabold uppercase text-heading tracking-tight leading-none">{{ $service->title }}</h1>
                    <div class="accent-line"></div>
                    <p class="text-sm sm:text-base text-subtext leading-relaxed font-light whitespace-pre-line">{{ $service->description ?: 'Belum ada deskripsi layanan.' }}</p>

                    @if($service->features && count($service->features) > 0)
                        <ul class="space-y-2 pt-2">
                            @foreach($service->features as $feature)
                                <li class="flex items-start gap-2 text-sm text-subtext">
                                    <svg class="w-4 h-4 text-[#0096c7] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    {{ $feature }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="lg:col-span-5">
                    <div class="editorial-card p-6 sm:p-8 space-y-5 border-t-4 border-t-[#0096c7]">
                        <div>
                            <span class="text-[10px] font-mono font-bold uppercase tracking-widest text-subtext">Mulai dari</span>
                            @if($service->has_discount && $service->discount_price)
                                <p class="font-display text-4xl font-extrabold text-heading mt-1">Rp {{ number_format($service->discount_price, 0, ',', '.') }}</p>
                                <p class="text-xs text-subtext line-through">Rp {{ number_format($service->price, 0, ',', '.') }}</p>
                            @elseif($service->price)
                                <p class="font-display text-4xl font-extrabold text-heading mt-1">Rp {{ number_format($service->price, 0, ',', '.') }}</p>
                            @else
                                <p class="font-display text-3xl font-extrabold text-heading mt-1">Hubungi Saya</p>
                            @endif
                        </div>
                        <p class="text-xs text-subtext leading-relaxed">Diskusikan kebutuhan, ruang lingkup, dan estimasi pengerjaan proyek Anda.</p>
                        <a href="{{ route('contact.index') }}" class="block w-full px-6 py-3 bg-[#0096c7] hover:bg-[#0077b6] text-white text-center text-xs uppercase font-extrabold tracking-wider transition-all">
                            Konsultasi Sekarang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</x-layouts.app-public>
