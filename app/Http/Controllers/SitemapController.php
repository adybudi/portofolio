<?php

namespace App\Http\Controllers;

use App\Models\Certification;
use App\Models\Experience;
use App\Models\Portfolio;
use App\Models\Product;
use App\Models\Service;
use App\Models\Tool;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    /**
     * Render an XML sitemap with real last-modified dates.
     */
    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml.v3', now()->addHour(), function () {
            $homeLastmod = collect([
                Portfolio::max('updated_at'),
                Product::max('updated_at'),
                Service::max('updated_at'),
                Tool::max('updated_at'),
                Experience::max('updated_at'),
                Certification::max('updated_at'),
            ])->filter()->max();

            $toolLastmod = date(DATE_ATOM, (int) @filemtime(config_path('tools.php')));

            $urls = [
                [
                    'loc' => route('home'),
                    'lastmod' => $homeLastmod ? \Illuminate\Support\Carbon::parse($homeLastmod)->toAtomString() : now()->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '1.0',
                ],
                [
                    'loc' => route('portfolio.index'),
                    'lastmod' => $this->atom(Portfolio::max('updated_at')),
                    'changefreq' => 'weekly',
                    'priority' => '0.9',
                ],
                [
                    'loc' => route('services.index'),
                    'lastmod' => $this->atom(Service::max('updated_at')),
                    'changefreq' => 'weekly',
                    'priority' => '0.9',
                ],
                [
                    'loc' => route('products.index'),
                    'lastmod' => $this->atom(Product::max('updated_at')),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ],
                [
                    'loc' => route('tools.index'),
                    'lastmod' => $this->atom(Tool::max('updated_at')),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ],
                [
                    'loc' => route('about'),
                    'lastmod' => now()->toAtomString(),
                    'changefreq' => 'monthly',
                    'priority' => '0.7',
                ],
                [
                    'loc' => route('contact.index'),
                    'lastmod' => now()->toAtomString(),
                    'changefreq' => 'monthly',
                    'priority' => '0.6',
                ],
            ];

            foreach (Portfolio::where('is_active', true)->get() as $portfolio) {
                $urls[] = [
                    'loc' => route('portfolio.show', $portfolio),
                    'lastmod' => $this->atom(optional($portfolio->updated_at)->toDateTimeString()),
                    'changefreq' => 'monthly',
                    'priority' => '0.8',
                ];
            }

            foreach (Service::where('is_active', true)->get() as $service) {
                $urls[] = [
                    'loc' => route('services.show', $service),
                    'lastmod' => $this->atom(optional($service->updated_at)->toDateTimeString()),
                    'changefreq' => 'monthly',
                    'priority' => '0.7',
                ];
            }

            foreach (Product::where('is_active', true)->get() as $product) {
                $urls[] = [
                    'loc' => route('products.show', $product),
                    'lastmod' => $this->atom(optional($product->updated_at)->toDateTimeString()),
                    'changefreq' => 'monthly',
                    'priority' => '0.7',
                ];
            }

            foreach (config('tools.tools', []) as $tool) {
                $urls[] = [
                    'loc' => route($tool['route']),
                    'lastmod' => $toolLastmod,
                    'changefreq' => 'monthly',
                    'priority' => '0.7',
                ];
            }

            return view('sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function atom(?string $value): string
    {
        return $value
            ? \Illuminate\Support\Carbon::parse($value)->toAtomString()
            : now()->toAtomString();
    }
}
