<?php

namespace Tests\Feature;

use App\Support\DocxLayoutFixer;
use DOMDocument;
use DOMXPath;
use Tests\TestCase;
use ZipArchive;

class DocxLayoutFixerTest extends TestCase
{
    public function test_page_break_is_moved_from_body_to_heading(): void
    {
        $directory = sys_get_temp_dir().'/docx-layout-'.uniqid();
        mkdir($directory);
        $input = $directory.'/input.docx';
        $output = $directory.'/output.docx';

        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .'<w:p><w:pPr><w:keepNext w:val="0"/><w:pageBreakBefore w:val="0"/><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr><w:r><w:t>Monitoring dan Evaluasi</w:t></w:r></w:p>'
            .'<w:p><w:pPr><w:pageBreakBefore/></w:pPr><w:r><w:t>Untuk monitoring dan evaluasi dilakukan secara bersamaan.</w:t></w:r></w:p>'
            .'</w:body></w:document>';

        $zip = new ZipArchive();
        $zip->open($input, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', $document);
        $zip->close();

        (new DocxLayoutFixer())->repair($input, $output);

        $zip->open($output);
        $fixed = $zip->getFromName('word/document.xml');
        $zip->close();

        $dom = new DOMDocument();
        $dom->loadXML($fixed);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $paragraphs = $xpath->query('//w:p');
        $heading = $paragraphs->item(0);
        $body = $paragraphs->item(1);

        $this->assertNotNull($xpath->query('./w:pPr/w:keepNext', $heading)->item(0));
        $this->assertNotNull($xpath->query('./w:pPr/w:keepLines', $heading)->item(0));
        $this->assertNotNull($xpath->query('./w:pPr/w:pageBreakBefore', $heading)->item(0));
        $this->assertNull($xpath->query('./w:pPr/w:pageBreakBefore', $body)->item(0));

        unlink($input);
        unlink($output);
        rmdir($directory);
    }
    public function test_forced_heading_repair_moves_the_page_break(): void
    {
        $directory = sys_get_temp_dir().'/docx-layout-'.uniqid();
        mkdir($directory);
        $input = $directory.'/input.docx';
        $output = $directory.'/output.docx';

        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .'<w:p><w:r><w:t>Monitoring dan Evaluasi</w:t></w:r></w:p>'
            .'<w:p><w:r><w:t>Untuk monitoring dan evaluasi dilakukan secara bersamaan.</w:t></w:r></w:p>'
            .'</w:body></w:document>';

        $zip = new ZipArchive();
        $zip->open($input, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', $document);
        $zip->close();

        (new DocxLayoutFixer())->repair($input, $output, ['Monitoring dan Evaluasi']);

        $zip->open($output);
        $fixed = $zip->getFromName('word/document.xml');
        $zip->close();

        $dom = new DOMDocument();
        $dom->loadXML($fixed);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $heading = $xpath->query('//w:p')->item(0);
        $this->assertNotNull($xpath->query('./w:pPr/w:keepNext', $heading)->item(0));
        $this->assertNotNull($xpath->query('./w:pPr/w:pageBreakBefore', $heading)->item(0));

        unlink($input);
        unlink($output);
        rmdir($directory);
    }

}
