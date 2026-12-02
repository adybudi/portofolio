<x-layouts.app-public :settings="$settings">

    <section class="py-12 sm:py-16 border-b border-slate-200 dark:border-slate-800 bg-[#edeef1]/50 dark:bg-[#111622]/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <span class="text-xs font-bold uppercase tracking-[0.25em] text-[#0096c7]">Kontak</span>
            <h1 class="mt-3 font-display text-4xl sm:text-6xl font-extrabold uppercase text-heading tracking-tight leading-none">Hubungi Saya</h1>
            <div class="accent-line mt-4"></div>
            <p class="mt-4 max-w-2xl text-sm sm:text-base text-subtext leading-relaxed font-light">
                Terbuka untuk proyek freelance, posisi purnawaktu, kolaborasi, dan konsultasi rekayasa perangkat lunak. Kirimkan detail kebutuhan Anda melalui form di bawah.
            </p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-5 space-y-5">
                    <div class="editorial-card p-6 space-y-4">
                        <h2 class="font-display text-2xl font-bold uppercase text-heading">Informasi Kontak</h2>
                        @if(!empty($settings['email']))
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-widest text-subtext block">Email</span>
                                <a href="mailto:{{ $settings['email'] }}" class="font-bold text-heading hover:text-[#0096c7]">{{ $settings['email'] }}</a>
                            </div>
                        @endif
                        @if(!empty($settings['linkedin_url']))
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-widest text-subtext block">LinkedIn</span>
                                <a href="{{ $settings['linkedin_url'] }}" target="_blank" rel="noopener noreferrer" class="font-bold text-heading hover:text-[#0096c7]">Lihat Profil LinkedIn</a>
                            </div>
                        @endif
                        @if(!empty($settings['github_url']))
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-widest text-subtext block">GitHub</span>
                                <a href="{{ $settings['github_url'] }}" target="_blank" rel="noopener noreferrer" class="font-bold text-heading hover:text-[#0096c7]">Lihat GitHub</a>
                            </div>
                        @endif
                    </div>
                    <div class="editorial-card p-6">
                        <p class="text-xs text-subtext leading-relaxed">
                            Sertakan konteks proyek, target waktu, dan kebutuhan utama agar diskusi bisa langsung masuk ke hal yang penting.
                        </p>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div class="p-6 sm:p-8 border border-[#0096c7] bg-white dark:bg-[#131924] shadow-xl">
                        @if(session('contact_success'))
                            <div class="mb-6 p-4 bg-emerald-500/10 border border-emerald-500/40 text-emerald-700 dark:text-emerald-300 text-xs font-semibold flex items-center gap-2">
                                <span>✓</span>
                                <span>{{ session('contact_success') }}</span>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('contact.send') }}" class="space-y-4">
                            @csrf
                            <input type="text" name="website_url" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
                            <x-honeypot />

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Nama Lengkap *</label>
                                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama Anda" class="w-full px-4 py-3 input-theme rounded-none text-xs">
                                    @error('name') <span class="text-[10px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Email *</label>
                                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="email@domain.com" class="w-full px-4 py-3 input-theme rounded-none text-xs">
                                    @error('email') <span class="text-[10px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div>
                                <label class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Subjek Pesan</label>
                                <input type="text" name="subject" value="{{ old('subject') }}" placeholder="Penawaran Proyek / Pertanyaan" class="w-full px-4 py-3 input-theme rounded-none text-xs">
                                @error('subject') <span class="text-[10px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-1">Isi Pesan *</label>
                                <textarea name="message" rows="5" required placeholder="Tuliskan detail ide atau pertanyaan proyek Anda..." class="w-full px-4 py-3 input-theme rounded-none text-xs leading-relaxed">{{ old('message') }}</textarea>
                                @error('message') <span class="text-[10px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            @if(config('services.turnstile.enabled'))
                                <div class="cf-turnstile w-full my-3" data-sitekey="{{ config('services.turnstile.site_key') }}" data-size="flexible" data-theme="auto"></div>
                                @error('cf-turnstile-response') <span class="text-[10px] text-rose-500 mt-1 block font-mono">{{ $message }}</span> @enderror
                            @endif

                            <button type="submit" class="w-full py-3 bg-[#0096c7] hover:bg-[#0077b6] text-white text-xs uppercase font-extrabold tracking-wider transition-all shadow-md">
                                Kirim Pesan Kontak
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

</x-layouts.app-public>
