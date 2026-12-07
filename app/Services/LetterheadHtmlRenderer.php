<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use ZipArchive;

class LetterheadHtmlRenderer
{
    public const PAGE_NUMBER_TOKEN = '{PAGE_NUM}';

    public const PAGE_COUNT_TOKEN = '{PAGE_COUNT}';

    /**
     * @return array{header: string, footer: string}
     */
    public function render(?string $docxPath): array
    {
        $empty = ['header' => '', 'footer' => ''];
        if ($docxPath === null || ! is_file($docxPath)) {
            return $empty;
        }

        $zip = new ZipArchive();
        if ($zip->open($docxPath) !== true) {
            return $empty;
        }

        try {
            return [
                'header' => $this->renderKind($zip, 'header'),
                'footer' => $this->renderKind($zip, 'footer'),
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * Usa el encabezado "default" y, si está vacío (membrete de primera página distinta), el de "first".
     */
    private function renderKind(ZipArchive $zip, string $kind): string
    {
        foreach (['default', 'first'] as $type) {
            $html = $this->renderStory($zip, $this->storyName($zip, $kind, $type));
            if (trim($html) !== '') {
                return $html;
            }
        }

        return '';
    }

    private function storyName(ZipArchive $zip, string $kind, string $type = 'default'): ?string
    {
        $document = $zip->getFromName('word/document.xml');
        $rels = $zip->getFromName('word/_rels/document.xml.rels');
        if (! is_string($document) || ! is_string($rels)) {
            return $type === 'default' && $zip->locateName('word/'.$kind.'1.xml') !== false ? $kind.'1.xml' : null;
        }

        if (! preg_match('/<w:'.$kind.'Reference\b[^>]*w:type="'.$type.'"[^>]*r:id="([^"]+)"/', $document, $match)
            && ! preg_match('/<w:'.$kind.'Reference\b[^>]*r:id="([^"]+)"[^>]*w:type="'.$type.'"/', $document, $match)) {
            return $type === 'default' && $zip->locateName('word/'.$kind.'1.xml') !== false ? $kind.'1.xml' : null;
        }

        $map = $this->relationships($rels);
        $target = $map[$match[1]] ?? null;
        if ($target === null) {
            return null;
        }

        $target = ltrim($target, '/');

        return str_starts_with($target, 'word/') ? substr($target, 5) : $target;
    }

    private function renderStory(ZipArchive $zip, ?string $name): string
    {
        if ($name === null) {
            return '';
        }

        $xml = $zip->getFromName('word/'.$name);
        if (! is_string($xml)) {
            return '';
        }

        $document = new DOMDocument();
        if (@$document->loadXML($xml) !== true || ! $document->documentElement instanceof DOMElement) {
            return '';
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
        $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $xpath->registerNamespace('wp', 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing');
        $images = $this->relationships((string) $zip->getFromName('word/_rels/'.basename($name).'.rels'));

        $html = '';
        foreach ($document->documentElement->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $html .= $this->renderBlock($child, $zip, $xpath, $images);
            }
        }

        return $html;
    }

    /**
     * @param  array<string, string>  $images
     */
    private function renderBlock(DOMElement $node, ZipArchive $zip, DOMXPath $xpath, array $images): string
    {
        return match ($node->localName) {
            'tbl' => $this->renderTable($node, $zip, $xpath, $images),
            'p' => $this->renderParagraph($node, $zip, $xpath, $images),
            default => '',
        };
    }

    /**
     * @param  array<string, string>  $images
     */
    private function renderTable(DOMElement $table, ZipArchive $zip, DOMXPath $xpath, array $images): string
    {
        $rows = '';
        foreach ($this->children($table, 'tr') as $row) {
            $cells = $this->children($row, 'tc');
            $widths = array_map(fn (DOMElement $cell): int => (int) $this->attribute($this->descendant($cell, 'tcW'), 'w:w'), $cells);
            $total = array_sum($widths);
            $htmlCells = '';
            foreach ($cells as $index => $cell) {
                $width = $total > 0 && $widths[$index] > 0 ? 'width:'.round(($widths[$index] / $total) * 100, 2).'%;' : '';
                $inner = '';
                foreach ($cell->childNodes as $child) {
                    if ($child instanceof DOMElement) {
                        $inner .= $this->renderBlock($child, $zip, $xpath, $images);
                    }
                }
                $htmlCells .= '<td style="vertical-align:middle;'.$width.'">'.$inner.'</td>';
            }
            $rows .= '<tr>'.$htmlCells.'</tr>';
        }

        return '<table style="width:100%;border-collapse:collapse;margin:0;">'.$rows.'</table>';
    }

    /**
     * @param  array<string, string>  $images
     */
    private function renderParagraph(DOMElement $paragraph, ZipArchive $zip, DOMXPath $xpath, array $images): string
    {
        $align = $this->attribute($this->descendant($paragraph, 'jc'), 'w:val');
        $border = $this->descendant($paragraph, 'bottom');
        $style = 'margin:0;line-height:1.15;';
        if (in_array($align, ['right', 'center', 'both'], true)) {
            $style .= 'text-align:'.($align === 'both' ? 'justify' : $align).';';
        }
        if ($border instanceof DOMElement) {
            $color = $this->hexColor($this->attribute($border, 'w:color')) ?: '2D76EB';
            $style .= 'border-bottom:1.5px solid #'.$color.';padding-bottom:2px;margin-bottom:3px;';
        }

        $skipText = false;
        $instruction = '';
        $inner = $this->renderRuns($paragraph, $zip, $xpath, $images, $skipText, $instruction);

        if (trim(strip_tags($inner)) === '' && ! str_contains($inner, '<img')) {
            return $border instanceof DOMElement ? '<div style="'.$style.'"></div>' : '';
        }

        return '<p style="'.$style.'">'.$inner.'</p>';
    }

    /**
     * @param  array<string, string>  $images
     */
    private function renderRuns(DOMElement $paragraph, ZipArchive $zip, DOMXPath $xpath, array $images, bool &$skipText, string &$instruction): string
    {
        $html = '';
        foreach ($paragraph->childNodes as $child) {
            if (! $child instanceof DOMElement || $child->localName !== 'r') {
                continue;
            }
            $html .= $this->renderRun($child, $zip, $xpath, $images, $skipText, $instruction);
        }

        return $html;
    }

    /**
     * @param  array<string, string>  $images
     */
    private function renderRun(DOMElement $run, ZipArchive $zip, DOMXPath $xpath, array $images, bool &$skipText, string &$instruction): string
    {
        $properties = $this->first($run, 'rPr');
        $bold = $this->first($properties, 'b') instanceof DOMElement;
        $color = $this->hexColor($this->attribute($this->first($properties, 'color'), 'w:val'));
        $size = (int) $this->attribute($this->first($properties, 'sz'), 'w:val');
        $style = '';
        if ($bold) {
            $style .= 'font-weight:bold;';
        }
        if ($color !== null) {
            $style .= 'color:#'.$color.';';
        }
        if ($size >= 8 && $size <= 48) {
            $style .= 'font-size:'.($size / 2).'pt;';
        }

        $html = '';
        foreach ($run->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }
            if ($child->localName === 'fldChar') {
                $type = $this->attribute($child, 'w:fldCharType');
                if ($type === 'begin') {
                    $instruction = '';
                    $skipText = false;
                } elseif ($type === 'separate') {
                    $token = $this->fieldToken($instruction);
                    if ($token !== null) {
                        $html .= e($token);
                        $skipText = true;
                    }
                } elseif ($type === 'end') {
                    $skipText = false;
                    $instruction = '';
                }
                continue;
            }
            if ($child->localName === 'instrText') {
                $instruction .= ' '.$child->textContent;
                continue;
            }
            if ($child->localName === 'br') {
                $html .= '<br>';
                continue;
            }
            if ($child->localName === 'drawing') {
                $html .= $this->renderDrawing($child, $zip, $xpath, $images);
                continue;
            }
            if ($child->localName === 'AlternateContent') {
                $drawing = $xpath->query('.//*[local-name()="drawing"]', $child)?->item(0);
                if ($drawing instanceof DOMElement) {
                    $html .= $this->renderDrawing($drawing, $zip, $xpath, $images);
                }
                continue;
            }
            if ($child->localName === 't' && ! $skipText) {
                $text = e($child->textContent);
                $html .= $style === '' ? $text : '<span style="'.$style.'">'.$text.'</span>';
            }
        }

        return $html;
    }

    /**
     * @param  array<string, string>  $images
     */
    private function renderDrawing(DOMElement $drawing, ZipArchive $zip, DOMXPath $xpath, array $images): string
    {
        $blip = $xpath->query('.//a:blip', $drawing)?->item(0);
        $extent = $xpath->query('.//wp:extent', $drawing)?->item(0);
        if (! $blip instanceof DOMElement) {
            return '';
        }

        $embed = $blip->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'embed');
        $target = $images[$embed] ?? null;
        if ($target === null) {
            return '';
        }

        $path = 'word/'.ltrim(preg_replace('#^(\.\./)+#', '', str_replace('\\', '/', $target)) ?? $target, '/');
        $bytes = $zip->getFromName($path);
        if (! is_string($bytes)) {
            return '';
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            default => 'image/png',
        };
        $width = $extent instanceof DOMElement ? max(1, (int) round(((int) $extent->getAttribute('cx')) / 9525)) : null;
        $height = $extent instanceof DOMElement ? max(1, (int) round(((int) $extent->getAttribute('cy')) / 9525)) : null;
        $size = $width && $height ? 'width:'.$width.'px;height:'.$height.'px;' : 'max-width:100%;height:auto;';

        return '<img src="data:'.$mime.';base64,'.base64_encode($bytes).'" style="'.$size.'display:block;" alt="">';
    }

    private function fieldToken(string $instruction): ?string
    {
        $instruction = strtoupper(trim($instruction));
        if (str_contains($instruction, 'NUMPAGES')) {
            return self::PAGE_COUNT_TOKEN;
        }
        if (str_contains($instruction, 'PAGE')) {
            return self::PAGE_NUMBER_TOKEN;
        }

        return null;
    }

    private function descendant(?DOMElement $node, string $name): ?DOMElement
    {
        if (! $node instanceof DOMElement) {
            return null;
        }
        foreach ($node->getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', $name) as $match) {
            return $match instanceof DOMElement ? $match : null;
        }

        return null;
    }

    /**
     * @return list<DOMElement>
     */
    private function children(DOMElement $node, string $name): array
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $name) {
                $children[] = $child;
            }
        }

        return $children;
    }

    private function first(?DOMElement $node, ?string $name): ?DOMElement
    {
        if (! $node instanceof DOMElement) {
            return null;
        }
        if ($name === null) {
            return $node;
        }
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $name) {
                return $child;
            }
        }

        return null;
    }

    private function attribute(?DOMElement $node, string $name): string
    {
        if (! $node instanceof DOMElement || ! $node->hasAttribute($name)) {
            return '';
        }

        return $node->getAttribute($name);
    }

    private function hexColor(string $value): ?string
    {
        return preg_match('/^[0-9A-Fa-f]{6}$/', $value) === 1 ? strtoupper($value) : null;
    }

    /**
     * @return array<string, string>
     */
    private function relationships(string $xml): array
    {
        $document = new DOMDocument();
        if ($xml === '' || @$document->loadXML($xml) !== true) {
            return [];
        }

        $map = [];
        foreach ($document->getElementsByTagName('Relationship') as $node) {
            if ($node instanceof DOMElement) {
                $map[$node->getAttribute('Id')] = $node->getAttribute('Target');
            }
        }

        return $map;
    }
}
