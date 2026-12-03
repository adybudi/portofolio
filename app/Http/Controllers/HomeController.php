<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Models\Tool;
use App\Models\Setting;
use App\Models\Experience;
use App\Models\Certification;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    /**
     * Display the main landing page in Full Indonesian.
     */
    public function index()
    {
        $rawAvatars = Setting::get('hero_avatars', null);
        $heroAvatars = [];
        if ($rawAvatars) {
            $decoded = json_decode($rawAvatars, true);
            if (is_array($decoded) && count($decoded) > 0) {
                $heroAvatars = $decoded;
            }
        }
        if (empty($heroAvatars)) {
            $fallback = Setting::get('hero_avatar', 'uploads/profile.webp');
            $heroAvatars = [$fallback];
        }

        $settings = [
            'site_name' => Setting::get('site_name', 'Ady Budisantika — Portofolio & Direktori Tools'),
            'hero_title' => Setting::get('hero_title', 'SOFTWARE DEVELOPER'),
            'hero_subtitle' => Setting::get('hero_subtitle', 'Software Developer dengan pengalaman dalam membangun aplikasi web yang efisien dan skalabel. Bersemangat untuk terus belajar dan berkontribusi dalam mengembangkan solusi teknologi inovatif.'),
            'about_text' => Setting::get('about_text', 'Software Developer dengan pengalaman dalam membangun aplikasi web yang efisien dan skalabel. Bersemangat untuk terus belajar dan berkontribusi dalam mengembangkan solusi teknologi inovatif.'),
            'skills' => array_values(array_filter(array_map('trim', explode(',', Setting::get('skills', 'jQuery, JavaScript, React.js, CSS, HTML5, MySQL, Laravel, PHP'))))),
            'github_url' => Setting::get('github_url', 'https://github.com/adybudi'),
            'linkedin_url' => Setting::get('linkedin_url', 'https://www.linkedin.com/in/ady-budisantika-2a6814335/'),
            'email' => Setting::get('email', 'madeady98@gmail.com'),
            'hero_avatar' => Setting::get('hero_avatar', 'uploads/profile.webp'),
            'hero_avatars' => $heroAvatars,
            'hero_hover_duration' => (int) Setting::get('hero_hover_duration', '2000'),
            'spline_embed_url' => Setting::get('spline_embed_url', ''),
            'seo_keywords' => Setting::get('seo_keywords', 'Ady Budisantika, Software Developer, Laravel, PHP, JavaScript, React.js, MySQL, Bali'),
            'seo_meta_desc' => Setting::get('seo_meta_desc', 'Portofolio Ady Budisantika, Software Developer di Bali. Berpengalaman membangun aplikasi web yang efisien dan skalabel.'),
            
            // Dynamic Section Visibility Controls
            'show_portfolio_section'     => Setting::get('show_portfolio_section', '1') === '1',
            'show_products_section'      => Setting::get('show_products_section', '1') === '1',
            'show_services_section'      => Setting::get('show_services_section', '1') === '1',
            'show_experience_section'    => Setting::get('show_experience_section', '1') === '1',
            'show_certifications_section'=> Setting::get('show_certifications_section', '1') === '1',
            'show_contact_section'       => Setting::get('show_contact_section', '1') === '1',

            // Impact Stats & Quote Settings
            'stat_years_experience' => Setting::get('stat_years_experience', '5+'),
            'stat_projects_completed' => Setting::get('stat_projects_completed', '40+'),
            'stat_satisfied_clients' => Setting::get('stat_satisfied_clients', '25+'),
            'editorial_quote' => Setting::get('editorial_quote', 'Pengembangan software bukan sekadar menulis baris kode, melainkan merancang solusi yang jernih, intuitif, dan berdampak nyata secara berkelanjutan.'),
            'cv_file_path' => Setting::get('cv_file_path', ''),
            'cv_download_count' => (int) Setting::get('cv_download_count', '0'),
        ];

        $portfolios = Portfolio::where('is_active', true)->orderByDesc('is_featured')->orderBy('id')->take(6)->get();
        $portfolioCategories = $portfolios->pluck('category')->filter()->unique()->values();
        $totalPortfoliosCount = Portfolio::where('is_active', true)->count();
        $tools = Tool::where('is_active', true)->latest()->take(6)->get();
        $experiences = Experience::orderBy('order', 'asc')->get();
        $certifications = Certification::orderBy('order', 'asc')->get();
        $latestProducts = Product::where('is_active', true)->orderBy('order', 'asc')->latest()->take(6)->get();
        $totalProductsCount = Product::where('is_active', true)->count();
        $services = Service::where('is_active', true)->orderBy('order', 'asc')->get();

        return view('home', compact('settings', 'portfolios', 'portfolioCategories', 'totalPortfoliosCount', 'tools', 'experiences', 'certifications', 'latestProducts', 'totalProductsCount', 'services'));
    }

    /**
     * Display the standalone Portfolio page with every project.
     */
    public function portfolio()
    {
        $settings = [
            'site_name' => Setting::get('site_name', 'Ady Budisantika — Portofolio Proyek'),
            'github_url' => Setting::get('github_url', 'https://github.com/adybudi'),
            'linkedin_url' => Setting::get('linkedin_url', 'https://www.linkedin.com/in/ady-budisantika-2a6814335/'),
            'email' => Setting::get('email', 'madeady98@gmail.com'),
            'hero_avatar' => Setting::get('hero_avatar', 'uploads/profile.webp'),
            'seo_keywords' => Setting::get('seo_keywords', 'Ady Budisantika, Software Developer, Laravel, PHP, JavaScript, React.js, MySQL, Bali'),
            'seo_meta_desc' => 'Kumpulan proyek aplikasi web, e-commerce, company profile, dan sistem informasi karya Ady Budisantika.',
            'cv_file_path' => Setting::get('cv_file_path', ''),
        ];

        $portfolios = Portfolio::where('is_active', true)->orderByDesc('is_featured')->orderBy('id')->get();
        $portfolioCategories = Portfolio::where('is_active', true)->select('category')->distinct()->pluck('category')->filter()->values();

        return view('portfolio', compact('settings', 'portfolios', 'portfolioCategories'));
    }

    /**
     * Display the standalone Services / Jasa page in Full Indonesian.
     */
    public function services()
    {
        $settings = [
            'site_name'    => Setting::get('site_name', 'Ady Budisantika — Jasa & Layanan'),
            'github_url'   => Setting::get('github_url', 'https://github.com/adybudi'),
            'linkedin_url' => Setting::get('linkedin_url', 'https://www.linkedin.com/in/ady-budisantika-2a6814335/'),
            'email'        => Setting::get('email', 'madeady98@gmail.com'),
            'seo_keywords' => Setting::get('seo_keywords', 'Jasa Pembuatan Website, Jasa Laravel, Freelance Developer, Ady Budisantika'),
            'seo_meta_desc'=> Setting::get('seo_meta_desc', 'Katalog jasa & layanan profesional karya Ady Budisantika. Dari pengembangan aplikasi web hingga konsultasi sistem.'),
            'cv_file_path' => Setting::get('cv_file_path', ''),
        ];

        $services = Service::where('is_active', true)->orderBy('order', 'asc')->get();

        return view('services', compact('settings', 'services'));
    }

    /**
     * Display the standalone Products page in Full Indonesian.
     */
    public function products()
    {
        $settings = [
            'site_name' => Setting::get('site_name', 'Ady Budisantika — Katalog Produk Digital'),
            'github_url' => Setting::get('github_url', 'https://github.com/adybudi'),
            'linkedin_url' => Setting::get('linkedin_url', 'https://www.linkedin.com/in/ady-budisantika-2a6814335/'),
            'email' => Setting::get('email', 'madeady98@gmail.com'),
            'seo_keywords' => Setting::get('seo_keywords', 'Katalog Produk, Source Code, E-Book, Ady Budisantika, Full Stack Engineer'),
            'seo_meta_desc' => Setting::get('seo_meta_desc', 'Katalog produk digital, source code, dan e-book karya Ady Budisantika.'),
            'cv_file_path' => Setting::get('cv_file_path', ''),
        ];

        $products = Product::where('is_active', true)->orderBy('order', 'asc')->latest()->get();
        $productCategories = Product::where('is_active', true)->select('category')->distinct()->pluck('category')->filter()->values();

        return view('products', compact('settings', 'products', 'productCategories'));
    }

    /**
     * Display the standalone Tools Hub page in Full Indonesian.
     */
    public function tools()
    {
        $settings = [
            'site_name' => Setting::get('site_name', 'Ady Budisantika — Direktori Tools Hub'),
            'github_url' => Setting::get('github_url', 'https://github.com/adybudi'),
            'linkedin_url' => Setting::get('linkedin_url', 'https://www.linkedin.com/in/ady-budisantika-2a6814335/'),
            'email' => Setting::get('email', 'madeady98@gmail.com'),
            'seo_keywords' => Setting::get('seo_keywords', 'Developer Tools, SQL Formatter, Regex Tester, Palette Generator, Ady Budisantika'),
            'seo_meta_desc' => Setting::get('seo_meta_desc', 'Kumpulan perkakas utilitas pengembang, generator, dan alat bantu mikro karya Ady Budisantika.'),
            'cv_file_path' => Setting::get('cv_file_path', ''),
        ];

        $tools = Tool::where('is_active', true)->latest()->get();
        $internalTools = config('tools.tools', []);
        $toolCategories = collect($internalTools)
            ->pluck('category')
            ->merge($tools->pluck('category'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('tools', compact('settings', 'tools', 'internalTools', 'toolCategories'));
    }

    public function portfolioDetail(Portfolio $portfolio)
    {
        abort_unless($portfolio->is_active, 404);

        $description = $portfolio->meta_description
            ?: \Illuminate\Support\Str::limit(strip_tags((string) $portfolio->description), 155);
        $canonical = $portfolio->canonical_url ?: route('portfolio.show', $portfolio);

        $settings = array_merge($this->publicBaseSettings(), [
            'site_name' => $portfolio->meta_title ?: $portfolio->title,
            'seo_title' => $portfolio->meta_title ?: $portfolio->title,
            'seo_keywords' => $portfolio->tech_stack ?: Setting::get('seo_keywords', ''),
            'seo_meta_desc' => $description,
            'seo_og_image' => $portfolio->og_image,
            'seo_og_image_alt' => $portfolio->title,
            'canonical' => $canonical,
            'og_type' => 'article',
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Portofolio', 'url' => route('portfolio.index')],
                ['name' => $portfolio->title, 'url' => $canonical],
            ],
            'schema_items' => [[
                '@type' => 'CreativeWork',
                '@id' => $canonical.'#project',
                'name' => $portfolio->title,
                'description' => $description,
                'url' => $canonical,
                'image' => uploaded_asset($portfolio->image_path),
                'creator' => ['@id' => url('/').'#person'],
                'keywords' => $portfolio->tech_stack,
                'dateModified' => optional($portfolio->updated_at)->toIso8601String(),
            ]],
        ]);

        return view('portfolio-detail', compact('portfolio', 'settings'));
    }

    public function productDetail(Product $product)
    {
        abort_unless($product->is_active, 404);

        $title = $product->title ?: 'Produk Digital';
        $description = $product->meta_description
            ?: \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 155);
        $canonical = $product->canonical_url ?: route('products.show', $product);

        $offers = null;
        if ($product->price !== null) {
            $offers = [
                '@type' => 'Offer',
                'price' => (string) $product->price,
                'priceCurrency' => 'IDR',
                'availability' => 'https://schema.org/InStock',
                'url' => $product->link ?: $canonical,
            ];
        }

        $productSchema = array_filter([
            '@type' => 'Product',
            '@id' => $canonical.'#product',
            'name' => $title,
            'description' => $description,
            'url' => $canonical,
            'image' => uploaded_asset($product->image_path),
            'category' => $product->category,
            'offers' => $offers,
        ], fn ($value) => $value !== null && $value !== '');

        $settings = array_merge($this->publicBaseSettings(), [
            'site_name' => $product->meta_title ?: $title,
            'seo_title' => $product->meta_title ?: $title,
            'seo_keywords' => $product->category ?: Setting::get('seo_keywords', ''),
            'seo_meta_desc' => $description,
            'seo_og_image' => $product->og_image,
            'seo_og_image_alt' => $title,
            'canonical' => $canonical,
            'og_type' => 'product',
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Produk', 'url' => route('products.index')],
                ['name' => $title, 'url' => $canonical],
            ],
            'schema_items' => [$productSchema],
        ]);

        return view('product-detail', compact('product', 'settings'));
    }

    public function serviceDetail(Service $service)
    {
        abort_unless($service->is_active, 404);

        $description = $service->meta_description
            ?: \Illuminate\Support\Str::limit(strip_tags((string) $service->description), 155);
        $canonical = $service->canonical_url ?: route('services.show', $service);

        $offers = null;
        if ($service->price !== null) {
            $offers = [
                '@type' => 'Offer',
                'price' => (string) ($service->has_discount && $service->discount_price ? $service->discount_price : $service->price),
                'priceCurrency' => 'IDR',
                'availability' => 'https://schema.org/InStock',
                'url' => $canonical,
            ];
        }

        $serviceSchema = array_filter([
            '@type' => 'Service',
            '@id' => $canonical.'#service',
            'name' => $service->title,
            'description' => $description,
            'url' => $canonical,
            'image' => uploaded_asset($service->image),
            'provider' => ['@id' => url('/').'#organization'],
            'offers' => $offers,
        ], fn ($value) => $value !== null && $value !== '');

        $settings = array_merge($this->publicBaseSettings(), [
            'site_name' => $service->meta_title ?: $service->title,
            'seo_title' => $service->meta_title ?: $service->title,
            'seo_meta_desc' => $description,
            'seo_og_image' => $service->og_image,
            'seo_og_image_alt' => $service->title,
            'canonical' => $canonical,
            'og_type' => 'website',
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Jasa & Layanan', 'url' => route('services.index')],
                ['name' => $service->title, 'url' => $canonical],
            ],
            'schema_items' => [$serviceSchema],
        ]);

        return view('service-detail', compact('service', 'settings'));
    }

    public function about()
    {
        $settings = array_merge($this->publicBaseSettings(), [
            'site_name' => 'Tentang Ady Budisantika',
            'seo_title' => 'Tentang Ady Budisantika — Software Developer & System Architect',
            'seo_meta_desc' => 'Profil, pengalaman kerja, dan keterampilan Ady Budisantika, software developer dan system architect di Bali.',
            'seo_og_image' => Setting::get('seo_og_image_path'),
            'canonical' => route('about'),
            'og_type' => 'profile',
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Tentang', 'url' => route('about')],
            ],
            'schema_items' => [[
                '@type' => 'ProfilePage',
                '@id' => route('about').'#profile',
                'name' => 'Tentang Ady Budisantika',
                'url' => route('about'),
                'mainEntity' => ['@id' => url('/').'#person'],
            ]],
        ]);

        $experiences = Experience::orderBy('order', 'asc')->get();
        $skills = array_values(array_filter(array_map('trim', explode(',', Setting::get('skills', '')))));

        return view('about', compact('settings', 'experiences', 'skills'));
    }

    public function contactPage()
    {
        $settings = array_merge($this->publicBaseSettings(), [
            'site_name' => 'Kontak Ady Budisantika',
            'seo_title' => 'Hubungi Ady Budisantika — Diskusi Proyek & Konsultasi',
            'seo_meta_desc' => 'Hubungi Ady Budisantika untuk diskusi proyek freelance, pengembangan aplikasi web, atau konsultasi sistem.',
            'seo_og_image' => Setting::get('seo_og_image_path'),
            'canonical' => route('contact.index'),
            'og_type' => 'website',
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Kontak', 'url' => route('contact.index')],
            ],
            'schema_items' => [[
                '@type' => 'ContactPage',
                '@id' => route('contact.index').'#contact',
                'name' => 'Kontak Ady Budisantika',
                'url' => route('contact.index'),
            ]],
        ]);

        return view('contact', compact('settings'));
    }

    private function publicBaseSettings(): array
    {
        return [
            'github_url' => Setting::get('github_url', 'https://github.com/adybudi'),
            'linkedin_url' => Setting::get('linkedin_url', 'https://www.linkedin.com/in/ady-budisantika-2a6814335/'),
            'email' => Setting::get('email', 'madeady98@gmail.com'),
            'hero_avatar' => Setting::get('hero_avatar', 'uploads/profile.webp'),
            'cv_file_path' => Setting::get('cv_file_path', ''),
        ];
    }

    /**
     * Track tool clicks & redirect to target URL.
     */
    public function launchTool(Tool $tool)
    {
        if (!$tool->is_active) {
            abort(404, 'Tool ini tidak aktif.');
        }

        if (!\Illuminate\Support\Str::startsWith($tool->url, ['http://', 'https://'])) {
            abort(400, 'URL tool tidak valid.');
        }

        // Click counters should not change the sitemap "last updated" date.
        Tool::withoutTimestamps(fn () => $tool->increment('clicks_count'));
        return redirect()->away($tool->url);
    }

    /**
     * Download CV PDF & Increment download count.
     */
    public function downloadCv()
    {
        $cvPath = Setting::get('cv_file_path');

        if (!$cvPath || !\Illuminate\Support\Str::startsWith($cvPath, 'uploads/cv/') || str_contains($cvPath, '..')) {
            return back()->with('error', 'Berkas CV tidak valid atau belum diunggah.');
        }

        $fullPath = public_path($cvPath);
        if (!file_exists($fullPath) && Storage::disk('public')->exists($cvPath)) {
            $fullPath = Storage::disk('public')->path($cvPath);
        }

        if (!file_exists($fullPath)) {
            return back()->with('error', 'Berkas CV belum diunggah oleh administrator.');
        }

        // Atomic counter update. Using the query builder bypasses the model
        // "saved" event, so the global settings cache is not flushed per download.
        Setting::firstOrCreate(['key' => 'cv_download_count'], ['value' => '0']);
        Setting::query()->where('key', 'cv_download_count')->increment('value');

        return response()->download($fullPath, 'CV_Ady_Budisantika.pdf');
    }
}
