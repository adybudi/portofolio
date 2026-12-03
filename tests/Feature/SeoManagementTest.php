<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SeoManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_render_canonical_robots_and_json_ld(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('<link rel="canonical" href="'.url('/').'">', false);
        $response->assertSee('<meta name="robots" content="index, follow">', false);
        $response->assertSee('application/ld+json', false);
        $response->assertSee('"@type":"Organization"', false);
        $response->assertSee('og:image', false);
    }

    public function test_title_template_and_google_verification_are_applied(): void
    {
        Setting::set('seo_site_title_template', '%title% — Tree System');
        Setting::set('seo_google_site_verification', 'verify-token_123');

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('— Tree System</title>', false);
        $response->assertSee('name="google-site-verification" content="verify-token_123"', false);
    }

    public function test_ga4_is_injected_and_allowed_by_csp_when_configured(): void
    {
        Setting::set('seo_ga4_id', 'G-TEST1234');

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('googletagmanager.com/gtag/js?id=G-TEST1234', false);
        $response->assertSee('G-TEST1234', false);

        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('https://www.googletagmanager.com', $csp);
        $this->assertStringContainsString('https://www.google-analytics.com', $csp);
    }

    public function test_invalid_ga4_id_is_ignored(): void
    {
        Setting::set('seo_ga4_id', 'javascript:alert(1)');

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee('googletagmanager.com', false);
    }

    public function test_sitemap_contains_public_pages_and_internal_tools(): void
    {
        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<urlset', false);
        $response->assertSee(route('tools.merge-pdf'), false);
        $response->assertSee(route('tools.compress-image'), false);
        $response->assertSee(route('tools.set-image-on-pdf'), false);
        $response->assertSee(route('tools.pdf-split-organize'), false);
        $response->assertSee(route('tools.pdf-to-jpg'), false);
        $response->assertSee(route('tools.image-to-pdf'), false);
        $response->assertSee(route('tools.exif-cleaner'), false);
        $response->assertSee(route('tools.heic-to-jpg'), false);
        $response->assertSee(route('tools.pdf-watermark'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.scanner'), false);
        $response->assertSee(route('tools.pas-foto'), false);
        $response->assertSee(route('tools.qr-code'), false);
        $response->assertSee('<lastmod>', false);
        $response->assertDontSee('/launch', false);
    }

    public function test_robots_txt_is_dynamic_and_blocks_private_routes(): void
    {
        $response = $this->get(route('robots'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $response->assertSee('Disallow: /admin/', false);
        $response->assertSee('Disallow: /login', false);
        $response->assertSee('Sitemap: '.route('sitemap'), false);
    }

    public function test_private_pages_send_x_robots_tag(): void
    {
        $this->get(route('login'))->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_admin_can_update_seo_settings(): void
    {
        $admin = User::first();

        $response = $this->actingAs($admin)->post(route('admin.settings.update'), [
            'site_name' => 'Test Site',
            'hero_title' => 'Hero',
            'hero_subtitle' => 'Subtitle',
            'about_text' => 'About',
            'seo_site_title_template' => '%title% — Test',
            'seo_meta_desc' => 'Deskripsi SEO test',
            'seo_keywords' => 'laravel, bali',
            'seo_robots_indexing' => 'noindex, nofollow',
            'seo_google_site_verification' => 'token_123',
            'seo_ga4_id' => 'G-ABCD1234',
            'seo_author_name' => 'Tester',
            'seo_twitter_handle' => '@tester',
            'seo_enable_schema_jsonld' => '1',
        ]);

        $response->assertRedirect(route('admin.settings.index'));
        $response->assertSessionHasNoErrors();

        $this->assertSame('%title% — Test', Setting::get('seo_site_title_template'));
        $this->assertSame('noindex, nofollow', Setting::get('seo_robots_indexing'));
        $this->assertSame('G-ABCD1234', Setting::get('seo_ga4_id'));
        $this->assertSame('1', Setting::get('seo_enable_schema_jsonld'));
    }

    public function test_tool_page_uses_software_application_schema(): void
    {
        $response = $this->get(route('tools.merge-pdf'));

        $response->assertOk();
        $response->assertSee('"@type":"SoftwareApplication"', false);
    }

    public function test_image_converter_uses_specific_seo_metadata_and_schema(): void
    {
        $response = $this->get(route('tools.image-converter'));

        $response->assertOk();
        $response->assertSee('"@type":"SoftwareApplication"', false);
        $response->assertSee('name="keywords" content="image converter, konversi gambar', false);
    }

    public function test_pdf_watermark_uses_specific_seo_metadata_and_schema(): void
    {
        $response = $this->get(route('tools.pdf-watermark'));

        $response->assertOk();
        $response->assertSee('"@type":"SoftwareApplication"', false);
        $response->assertSee('name="keywords" content="pdf page numbers, nomor halaman pdf', false);
    }

    public function test_heic_to_jpg_uses_specific_seo_metadata_and_schema(): void
    {
        $response = $this->get(route('tools.heic-to-jpg'));

        $response->assertOk();
        $response->assertSee('"@type":"SoftwareApplication"', false);
        $response->assertSee('name="keywords" content="heic to jpg, convert heic', false);
    }

    public function test_pdf_split_organize_uses_specific_seo_metadata_and_schema(): void
    {
        $response = $this->get(route('tools.pdf-split-organize'));

        $response->assertOk();
        $response->assertSee('"@type":"SoftwareApplication"', false);
        $response->assertSee('name="keywords" content="split pdf, pisah pdf', false);
    }

    public function test_set_image_on_docx_uses_specific_seo_metadata_and_schema(): void
    {
        $response = $this->get(route('tools.set-image-on-pdf'));

        $response->assertOk();
        $response->assertSee('"@type":"SoftwareApplication"', false);
        $response->assertSee('name="keywords" content="set image on pdf, tempel gambar pdf', false);
    }

    public function test_scanner_uses_specific_seo_metadata_and_schema(): void
    {
        $response = $this->get(route('tools.scanner'));

        $response->assertOk();
        $response->assertSee('"@type":"SoftwareApplication"', false);
        $response->assertSee('name="keywords" content="scanner online, scan dokumen', false);
    }

    public function test_pas_foto_uses_specific_seo_metadata_and_schema(): void
    {
        $response = $this->get(route('tools.pas-foto'));

        $response->assertOk();
        $response->assertSee('"@type":"SoftwareApplication"', false);
        $response->assertSee('name="keywords" content="pas foto online, buat pas foto 3x4', false);
    }

    public function test_qr_code_uses_specific_seo_metadata_and_schema(): void
    {
        $response = $this->get(route('tools.qr-code'));

        $response->assertOk();
        $response->assertSee('"@type":"SoftwareApplication"', false);
        $response->assertSee('name="keywords" content="qr code generator, buat qr code', false);
    }

    public function test_pdf_to_jpg_uses_specific_seo_metadata_and_schema(): void
    {
        $response = $this->get(route('tools.pdf-to-jpg'));

        $response->assertOk();
        $response->assertSee('"@type":"SoftwareApplication"', false);
        $response->assertSee('name="keywords" content="pdf to jpg, pdf ke jpg', false);
    }

    public function test_image_to_pdf_uses_specific_seo_metadata_and_schema(): void
    {
        $response = $this->get(route('tools.image-to-pdf'));

        $response->assertOk();
        $response->assertSee('"@type":"SoftwareApplication"', false);
        $response->assertSee('name="keywords" content="image to pdf, jpg to pdf', false);
    }

    public function test_exif_cleaner_uses_specific_seo_metadata_and_schema(): void
    {
        $response = $this->get(route('tools.exif-cleaner'));

        $response->assertOk();
        $response->assertSee('"@type":"SoftwareApplication"', false);
        $response->assertSee('name="keywords" content="exif cleaner, hapus metadata foto', false);
    }

    public function test_admin_settings_page_renders_the_seo_section(): void
    {
        $admin = User::first();

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('SEO, Meta Tag', false)
            ->assertSee('name="seo_og_image"', false);
    }

    public function test_invalid_robots_and_ga4_values_are_rejected(): void
    {
        $admin = User::first();

        $response = $this->actingAs($admin)->post(route('admin.settings.update'), [
            'site_name' => 'Test Site',
            'hero_title' => 'Hero',
            'hero_subtitle' => 'Subtitle',
            'about_text' => 'About',
            'seo_robots_indexing' => 'evil, follow',
            'seo_ga4_id' => 'not-a-ga4-id',
        ]);

        $response->assertSessionHasErrors(['seo_robots_indexing', 'seo_ga4_id']);
    }

    public function test_non_admin_cannot_update_seo_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.settings.update'), [
            'site_name' => 'Hacked',
            'hero_title' => 'Hero',
            'hero_subtitle' => 'Subtitle',
            'about_text' => 'About',
        ])->assertStatus(403);
    }

    public function test_og_image_requires_a_valid_image(): void
    {
        $admin = User::first();

        $file = UploadedFile::fake()->createWithContent('og.jpg', 'not an image');

        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'site_name' => 'Test Site',
            'hero_title' => 'Hero',
            'hero_subtitle' => 'Subtitle',
            'about_text' => 'About',
            'seo_og_image' => $file,
        ])->assertSessionHasErrors('seo_og_image');
    }
}
