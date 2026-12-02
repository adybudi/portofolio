<x-layouts.app-public :settings="$settings">

    <section class="py-12 sm:py-16 border-b border-slate-200 dark:border-slate-800 bg-[#edeef1]/50 dark:bg-[#111622]/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('products.index') }}" class="text-[10px] font-mono font-bold uppercase tracking-widest text-subtext hover:text-[#0096c7]">
                &larr; Kembali ke Produk
            </a>

            <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                <div class="lg:col-span-5">
                    <div class="aspect-[4/3] overflow-hidden border border-slate-300 dark:border-slate-800 bg-slate-100 dark:bg-slate-900 shadow-xl">
                        @if($product->image_path)
                            <img src="{{ uploaded_asset($product->image_path) }}" alt="{{ $product->title ?: 'Produk Digital' }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 p-6 text-center">
                                <span class="text-[11px] font-mono uppercase font-bold text-subtext">Produk Digital</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-7 space-y-5">
                    <span class="text-xs font-bold uppercase tracking-[0.25em] text-[#0096c7]">{{ $product->category ?: 'Produk Digital' }}</span>
                    <h1 class="font-display text-4xl sm:text-6xl font-extrabold uppercase text-heading tracking-tight leading-none">{{ $product->title ?: 'Produk Digital' }}</h1>
                    <div class="accent-line"></div>

                    @if($product->price !== null)
                        <div class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-500/10 border border-emerald-500/40 text-emerald-600 dark:text-emerald-400 font-mono font-extrabold">
                            Rp {{ number_format($product->price, 0, ',', '.') }}
                        </div>
                    @endif

                    <p class="text-sm sm:text-base text-subtext leading-relaxed font-light whitespace-pre-line">{{ $product->description ?: 'Belum ada deskripsi produk.' }}</p>

                    <div class="flex flex-wrap gap-3 pt-4">
                        @if($product->link)
                            <a href="{{ $product->link }}" target="_blank" rel="noopener noreferrer" class="px-6 py-3 bg-[#0096c7] hover:bg-[#0077b6] text-white text-xs uppercase font-extrabold tracking-wider transition-all">
                                Beli / Lihat Produk
                            </a>
                        @endif
                        <a href="{{ route('contact.index') }}" class="px-6 py-3 border border-slate-400 dark:border-slate-700 text-heading text-xs uppercase font-extrabold tracking-wider hover:bg-slate-200 dark:hover:bg-slate-800 transition-all">
                            Tanya Produk
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</x-layouts.app-public>
