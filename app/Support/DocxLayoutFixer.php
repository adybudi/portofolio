<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class DocxLayoutFixer
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public function repair(string $input, string $output, array $forcedHeadings = []): void
    {
        if (! copy($input, $output)) {
            throw new RuntimeException('Unable to stage DOCX for repair.');
        }

        $zip = new ZipArchive();

        if ($zip->open($output) !== true) {
            throw new RuntimeException('Unable to open DOCX for repair.');
        }

        $xml = $zip->getFromName('word/document.xml');

        if ($xml === false) {
            $zip->close();

            throw new RuntimeException('DOCX document.xml is missing.');
        }

        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml, LIBXML_NONET);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded || $errors) {
            $zip->close();

            throw new RuntimeException('DOCX document.xml is not valid XML.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', self::W_NS);

        $forced = array_values(array_filter(array_map(
            fn ($heading) => $this->normalizeHeading((string) $heading),
            $forcedHeadings
        )));

        $paragraphs = $xpath->query('//w:p');

        if ($paragraphs === false) {
            $zip->close();

            throw new RuntimeException('DOCX paragraphs are missing.');
        }

        foreach ($paragraphs as $paragraph) {
            if (! $paragraph instanceof DOMElement) {
                continue;
            }

            $text = $this->textContent($xpath, $paragraph);
            $paragraphProperties = $this->paragraphProperties($paragraph, $document);

            if (! $this->isHeading($xpath, $paragraphProperties, $text, $forced)) {
                continue;
            }

            $this->ensureFlag($paragraphProperties, 'keepNext', $document);
            $this->ensureFlag($paragraphProperties, 'keepLines', $document);

            $next = $this->nextContentParagraph($xpath, $paragraph, $document);
            $moveBreak = in_array($this->normalizeHeading($text), $forced, true);

            if ($next) {
                $nextProperties = $this->paragraphProperties($next, $document);

                if ($this->hasFlag($nextProperties, 'pageBreakBefore')) {
                    $this->removeFlag($nextProperties, 'pageBreakBefore');
                    $moveBreak = true;
                }

                if ($this->hasLeadingPageBreak($xpath, $next)) {
                    $this->removeLeadingPageBreaks($xpath, $next);
                    $moveBreak = true;
                }
            }

            if ($moveBreak) {
                $this->ensureFlag($paragraphProperties, 'pageBreakBefore', $document);
            }
        }

        $zip->deleteName('word/document.xml');
        $zip->addFromString('word/document.xml', $document->saveXML());
        $zip->close();
    }

    private function isHeading(DOMXPath $xpath, DOMElement $properties, string $text, array $forced): bool
    {
        $normalized = $this->normalizeHeading($text);

        if ($normalized !== '' && in_array($normalized, $forced, true)) {
            return true;
        }

        $short = mb_strlen($text) <= 120;

        if ($short && $this->hasFlag($properties, 'keepNext')) {
            return true;
        }

        if ($short && $xpath->query('./w:keepNext', $properties)?->length) {
            return true;
        }

        if ($short && $xpath->query('./w:outlineLvl', $properties)?->length) {
            return true;
        }

        if ($short && $xpath->query('./w:numPr', $properties)?->length) {
            return true;
        }

        $style = $xpath->query('./w:pStyle', $properties)?->item(0);

        if ($style instanceof DOMElement && preg_match('/heading|judul|title/i', $style->getAttributeNS(self::W_NS, 'val'))) {
            return true;
        }

        return $short && (bool) preg_match('/^\d+(?:\.\d+)*\.?\s+\S/u', $text);
    }

    private function nextContentParagraph(DOMXPath $xpath, DOMElement $paragraph, DOMDocument $document): ?DOMElement
    {
        $node = $paragraph->nextSibling;

        while ($node) {
            if ($node instanceof DOMElement && $node->localName === 'p') {
                $text = $this->textContent($xpath, $node);
                $properties = $this->paragraphProperties($node, $document);

                if ($text === '') {
                    $this->removeFlag($properties, 'pageBreakBefore');
                    $this->removeLeadingPageBreaks($xpath, $node);
                    $node = $node->nextSibling;
                    continue;
                }

                return $node;
            }

            $node = $node->nextSibling;
        }

        return null;
    }

    private function hasLeadingPageBreak(DOMXPath $xpath, DOMElement $paragraph): bool
    {
        $nodes = $xpath->query('.//*', $paragraph);

        if ($nodes === false) {
            return false;
        }

        foreach ($nodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            if ($node->localName === 't' && trim($node->textContent) !== '') {
                return false;
            }

            if ($node->localName === 'br' && $node->getAttributeNS(self::W_NS, 'type') === 'page') {
                return true;
            }
        }

        return false;
    }

    private function removeLeadingPageBreaks(DOMXPath $xpath, DOMElement $paragraph): void
    {
        $breaks = $xpath->query('.//w:br[@w:type="page"]', $paragraph);

        if (! $breaks) {
            return;
        }

        foreach (iterator_to_array($breaks) as $break) {
            $break->parentNode?->removeChild($break);
        }
    }

    private function paragraphProperties(DOMElement $paragraph, DOMDocument $document): DOMElement
    {
        foreach ($paragraph->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'pPr') {
                return $child;
            }
        }

        $properties = $document->createElementNS(self::W_NS, 'w:pPr');
        $paragraph->insertBefore($properties, $paragraph->firstChild);

        return $properties;
    }

    private function ensureFlag(DOMElement $properties, string $name, DOMDocument $document): void
    {
        $flag = null;

        foreach ($properties->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $name) {
                $flag = $child;
                break;
            }
        }

        if (! $flag) {
            $flag = $document->createElementNS(self::W_NS, 'w:'.$name);
            $properties->appendChild($flag);
        }

        $flag->removeAttributeNS(self::W_NS, 'val');
        $flag->removeAttribute('w:val');
    }

    private function hasFlag(DOMElement $properties, string $name): bool
    {
        foreach ($properties->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $name) {
                $value = $child->getAttributeNS(self::W_NS, 'val');

                return ! in_array($value, ['0', 'false', 'off'], true);
            }
        }

        return false;
    }

    private function removeFlag(DOMElement $properties, string $name): void
    {
        foreach (iterator_to_array($properties->childNodes) as $child) {
            if ($child instanceof DOMElement && $child->localName === $name) {
                $properties->removeChild($child);
            }
        }
    }

    private function textContent(DOMXPath $xpath, DOMElement $paragraph): string
    {
        $texts = $xpath->query('.//w:t', $paragraph);

        if (! $texts) {
            return '';
        }

        $value = '';

        foreach ($texts as $text) {
            $value .= $text->textContent;
        }

        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }

    private function normalizeHeading(string $text): string
    {
        $normalized = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text) ?? ''));
        $normalized = preg_replace('/^\d+(?:\.\d+)*\.?\s*/u', '', $normalized) ?? $normalized;

        return trim($normalized);
    }
}
