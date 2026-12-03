<?php

namespace Tests\Feature;

use App\Models\Tool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternalToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_tools_hub_lists_the_internal_tools(): void
    {
        $response = $this->get(route('tools.index'));

        $response->assertOk();
        $response->assertSee('Merge PDF');
        $response->assertSee('Image Compressor');
        $response->assertSee('Set Image On PDF');
        $response->assertSee('PDF Split & Organize');
        $response->assertSee('PDF to JPG');
        $response->assertSee('Image to PDF');
        $response->assertSee('HEIC to JPG');
        $response->assertSee('EXIF Metadata Cleaner');
        $response->assertSee('PDF Page Numbers & Watermark');
        $response->assertSee('Image Converter & Resizer');
        $response->assertSee('id="tool-category-filter"', false);
        $response->assertSee('Semua Kategori');
        $response->assertSee('Scanner');
        $response->assertSee('Pas Foto Maker');
        $response->assertSee('QR Code Generator & Reader');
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
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.pdf-watermark'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.heic-to-jpg'), false);
        $response->assertSee(route('tools.pdf-watermark'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.pdf-watermark'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.scanner'), false);
        $response->assertSee(route('tools.pas-foto'), false);
        $response->assertSee(route('tools.qr-code'), false);
    }

    public function test_merge_pdf_page_is_available(): void
    {
        $response = $this->get(route('tools.merge-pdf'));

        $response->assertOk();
        $response->assertSee('MERGE PDF');
        $response->assertSee('data-tool="merge-pdf"', false);
        $response->assertSee('id="merge-pdf-input"', false);
    }

    public function test_compress_image_page_is_available(): void
    {
        $response = $this->get(route('tools.compress-image'));

        $response->assertOk();
        $response->assertSee('IMAGE COMPRESSOR');
        $response->assertSee('data-tool="compress-image"', false);
        $response->assertSee('id="ci-input"', false);
    }

    public function test_set_image_on_docx_page_is_available(): void
    {
        $response = $this->get(route('tools.set-image-on-pdf'));

        $response->assertOk();
        $response->assertSee('SET IMAGE ON PDF');
        $response->assertSee('data-tool="set-image-on-docx"', false);
        $response->assertSee('id="sid-doc-input"', false);
        $response->assertSee('id="sid-download-pdf"', false);
        $response->assertSee('id="sid-convert-loader"', false);
        $response->assertSee('value="noshadow"', false);
        $response->assertSee('Auto (Putih Kertas)');
    }

    public function test_scanner_page_is_available(): void
    {
        $response = $this->get(route('tools.scanner'));

        $response->assertOk();
        $response->assertSee('SCANNER');
        $response->assertSee('data-tool="scanner"', false);
        $response->assertSee('id="scanner-mode-single"', false);
        $response->assertSee('id="scanner-mode-batch"', false);
        $response->assertSee('id="scanner-input"', false);
        $response->assertSee('id="scanner-add-pages-card"', false);
        $response->assertSee('id="scanner-download-pdf"', false);
    }

    public function test_pas_foto_page_is_available(): void
    {
        $response = $this->get(route('tools.pas-foto'));

        $response->assertOk();
        $response->assertSee('PAS FOTO MAKER');
        $response->assertSee('data-tool="pas-foto"', false);
        $response->assertSee('id="pf-input"', false);
        $response->assertSee('id="pf-size-3x4"', false);
        $response->assertSee('id="pf-download-pdf"', false);
    }

    public function test_pdf_split_organize_page_is_available(): void
    {
        $response = $this->get(route('tools.pdf-split-organize'));

        $response->assertOk();
        $response->assertSee('PDF SPLIT &amp; ORGANIZE', false);
        $response->assertSee('data-tool="pdf-split-organize"', false);
        $response->assertSee('id="pso-input"', false);
        $response->assertSee('id="pso-download-pdf"', false);
        $response->assertSee('id="pso-split-range"', false);
    }

    public function test_qr_code_page_is_available(): void
    {
        $response = $this->get(route('tools.qr-code'));

        $response->assertOk();
        $response->assertSee('QR CODE');
        $response->assertSee('data-tool="qr-code"', false);
        $response->assertSee('id="qr-text"', false);
        $response->assertSee('id="qr-canvas"', false);
        $response->assertSee('id="qr-scan-input"', false);
        $response->assertSee('id="qr-download-png"', false);
    }

    public function test_heic_to_jpg_page_is_available(): void
    {
        $response = $this->get(route('tools.heic-to-jpg'));

        $response->assertOk();
        $response->assertSee('HEIC TO JPG');
        $response->assertSee('data-tool="heic-to-jpg"', false);
        $response->assertSee('id="heic-input"', false);
        $response->assertSee('id="heic-convert"', false);
        $response->assertSee('id="heic-download-all"', false);
    }

    public function test_pdf_to_jpg_page_is_available(): void
    {
        $response = $this->get(route('tools.pdf-to-jpg'));

        $response->assertOk();
        $response->assertSee('PDF TO JPG');
        $response->assertSee('data-tool="pdf-to-jpg"', false);
        $response->assertSee('id="p2j-input"', false);
        $response->assertSee('id="p2j-convert"', false);
        $response->assertSee('id="p2j-download-all"', false);
    }

    public function test_pdf_watermark_page_is_available(): void
    {
        $response = $this->get(route('tools.pdf-watermark'));

        $response->assertOk();
        $response->assertSee('PDF PAGE NUMBERS &amp; WATERMARK', false);
        $response->assertSee('data-tool="pdf-watermark"', false);
        $response->assertSee('id="pw-input"', false);
        $response->assertSee('id="pw-tab-numbers"', false);
        $response->assertSee('id="pw-apply"', false);
    }

    public function test_image_to_pdf_page_is_available(): void
    {
        $response = $this->get(route('tools.image-to-pdf'));

        $response->assertOk();
        $response->assertSee('IMAGE TO PDF');
        $response->assertSee('data-tool="image-to-pdf"', false);
        $response->assertSee('id="i2p-input"', false);
        $response->assertSee('id="i2p-download"', false);
        $response->assertSee('id="i2p-list"', false);
    }

    public function test_exif_cleaner_page_is_available(): void
    {
        $response = $this->get(route('tools.exif-cleaner'));

        $response->assertOk();
        $response->assertSee('EXIF CLEANER');
        $response->assertSee('data-tool="exif-cleaner"', false);
        $response->assertSee('id="exif-input"', false);
        $response->assertSee('id="exif-clean"', false);
        $response->assertSee('id="exif-download-all"', false);
    }

    public function test_image_converter_page_is_available(): void
    {
        $response = $this->get(route('tools.image-converter'));

        $response->assertOk();
        $response->assertSee('IMAGE CONVERTER');
        $response->assertSee('data-tool="image-converter"', false);
        $response->assertSee('id="ic-input"', false);
        $response->assertSee('id="ic-convert"', false);
        $response->assertSee('id="ic-download-all"', false);
    }

    public function test_inactive_external_tools_are_not_listed(): void
    {
        Tool::create([
            'name' => 'External Secret Tool',
            'slug' => 'external-secret-tool',
            'description' => 'Should not be visible',
            'url' => 'https://example.com',
            'category' => 'External',
            'is_active' => false,
        ]);

        $response = $this->get(route('tools.index'));

        $response->assertOk();
        $response->assertDontSee('External Secret Tool');
    }

    public function test_sitemap_lists_the_internal_tools(): void
    {
        $response = $this->get(route('sitemap'));

        $response->assertOk();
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
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.pdf-watermark'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.heic-to-jpg'), false);
        $response->assertSee(route('tools.pdf-watermark'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.pdf-watermark'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.image-converter'), false);
        $response->assertSee(route('tools.scanner'), false);
        $response->assertSee(route('tools.pas-foto'), false);
        $response->assertSee(route('tools.qr-code'), false);
    }
}
