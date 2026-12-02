@php($seoItem = $item ?? null)

<div class="pt-6 border-t border-slate-200 dark:border-slate-800 space-y-5">
    <div>
        <h3 class="font-display text-lg font-bold uppercase text-heading">SEO &amp; Media Sosial</h3>
        <p class="text-xs text-subtext mt-1">Opsional. Jika kosong, sistem memakai pengaturan SEO global.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-2">Meta Title</label>
            <input type="text" name="meta_title" value="{{ old('meta_title', $seoItem?->meta_title) }}" maxlength="255" class="input input-theme w-full rounded-none text-xs" placeholder="Judul khusus untuk Google">
            @error('meta_title') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
        </div>
        <div>
            <label class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-2">Canonical URL</label>
            <input type="url" name="canonical_url" value="{{ old('canonical_url', $seoItem?->canonical_url) }}" maxlength="255" class="input input-theme w-full rounded-none text-xs" placeholder="Kosongkan untuk URL otomatis">
            @error('canonical_url') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
        </div>
    </div>

    <div>
        <label class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-2">Meta Description</label>
        <textarea name="meta_description" rows="3" maxlength="500" class="textarea textarea-bordered input-theme w-full rounded-none text-xs leading-relaxed" placeholder="Deskripsi halaman untuk mesin pencari (maks. 500 karakter)">{{ old('meta_description', $seoItem?->meta_description) }}</textarea>
        @error('meta_description') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
    </div>

    <div>
        <label class="block text-[10px] font-extrabold uppercase tracking-widest text-subtext mb-2">OG Image (1200 × 630 px)</label>
        @if($seoItem?->og_image)
            <div class="mb-3 flex items-center gap-4">
                <img src="{{ uploaded_asset($seoItem->og_image) }}" alt="OG Image" class="w-28 h-16 object-cover border border-slate-300 dark:border-slate-700">
                <span class="text-xs text-subtext">OG image saat ini. Upload baru untuk mengganti.</span>
            </div>
        @endif
        <input type="file" name="og_image" accept="image/jpeg,image/png,image/webp" class="file-input file-input-bordered input-theme w-full rounded-none text-xs">
        <p class="text-[10px] text-subtext mt-1">Wajib rasio banner 1200 × 630 px. Format JPEG, PNG, atau WebP. Maks. 3MB.</p>
        @error('og_image') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
    </div>
</div>
