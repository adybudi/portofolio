<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class DocxPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_docx_preview_uses_configured_converter(): void
    {
        config(['tools.docx_converter_url' => 'https://converter.test/forms/libreoffice/convert']);

        Http::fake([
            'converter.test/*' => Http::response('%PDF-1.7 preview', 200, ['Content-Type' => 'application/pdf']),
        ]);

        $response = $this->post(route('tools.set-image-on-docx.render'), [
            'document' => $this->docxFixture(),
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertContent('%PDF-1.7 preview');
        Http::assertSentCount(1);
    }

    public function test_docx_preview_rejects_invalid_docx_structure(): void
    {
        $file = UploadedFile::fake()->createWithContent('broken.docx', 'not a zip');

        $this->post(route('tools.set-image-on-docx.render'), [
            'document' => $file,
        ])->assertUnprocessable();
    }

    public function test_docx_preview_requires_docx_extension(): void
    {
        $this->post(route('tools.set-image-on-docx.render'), [
            'document' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
        ])->assertUnprocessable();
    }

    private function docxFixture(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'docx-preview-');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<Types/>');
        $zip->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body/></w:document>');
        $zip->addFromString('word/_rels/document.xml.rels', '<Relationships/>');
        $zip->close();

        return new UploadedFile(
            $path,
            'document.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );
    }
}
