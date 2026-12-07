<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Throwable;
use ZipArchive;

class LetterheadDocumentApplier
{
    public function canApply(?string $letterheadPath): bool
    {
        if ($letterheadPath === null || ! is_file($letterheadPath)) {
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($letterheadPath) !== true) {
            return false;
        }

        $applicable = $this->storyParts($zip) !== [];
        $zip->close();

        return $applicable;
    }

    /**
     * Copia encabezados y pies del Word de membrete al documento generado.
     * Devuelve true solo si el resultado quedó verificado; ante cualquier fallo deja el archivo intacto
     * y registra el motivo para que quien llama pueda usar el membrete de respaldo.
     */
    public function apply(string $documentPath, string $letterheadPath): bool
    {
        if (! $this->canApply($letterheadPath) || ! is_file($documentPath)) {
            return false;
        }

        $backup = $documentPath.'.bak';
        if (! @copy($documentPath, $backup)) {
            Log::warning('Membrete: no se pudo respaldar el documento antes de aplicarlo.', ['document' => $documentPath]);

            return false;
        }

        try {
            $applied = $this->copyStories($documentPath, $letterheadPath) && $this->hasStories($documentPath);
        } catch (Throwable $exception) {
            Log::warning('Membrete: falló la aplicación del Word de membrete.', ['error' => $exception->getMessage()]);
            $applied = false;
        }

        if (! $applied) {
            @copy($backup, $documentPath);
        }
        @unlink($backup);

        return $applied;
    }

    private function copyStories(string $documentPath, string $letterheadPath): bool
    {
        $source = new ZipArchive();
        $target = new ZipArchive();

        if ($source->open($letterheadPath) !== true) {
            return false;
        }
        if ($target->open($documentPath) !== true) {
            $source->close();

            return false;
        }

        $parts = $this->storyParts($source);
        $documentRels = $target->getFromName('word/_rels/document.xml.rels');
        $document = $target->getFromName('word/document.xml');

        if ($parts === [] || ! is_string($documentRels) || ! is_string($document)) {
            $source->close();
            $target->close();

            return false;
        }

        $nextRelationId = $this->nextRelationId($documentRels);
        $relationMap = [];
        $mediaExtensions = [];

        foreach ($parts as $part) {
            $relationMap[$part['id']] = 'rId'.$nextRelationId;
            $nextRelationId++;
            $this->copyStory($source, $target, $part['target'], $mediaExtensions);
            $documentRels = $this->appendRelationship(
                $documentRels,
                $relationMap[$part['id']],
                $part['type'],
                $part['target']
            );
        }

        $sourceDocument = (string) $source->getFromName('word/document.xml');
        $document = $this->attachStories($document, $this->sectionMarkup($source, $relationMap));
        if ($this->usesDifferentFirstPage($sourceDocument)) {
            $document = $this->enableFirstPageHeader($document);
        }
        $this->copyMissingStyles($source, $target, $parts);

        $this->put($target, 'word/_rels/document.xml.rels', $documentRels);
        $this->put($target, 'word/document.xml', $document);
        $this->ensureContentTypes($target, $parts, $mediaExtensions);
        $this->copyEvenAndOddHeaders($source, $target);

        $source->close();

        return $target->close();
    }

    private function hasStories(string $documentPath): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($documentPath) !== true) {
            return false;
        }

        $document = (string) $zip->getFromName('word/document.xml');
        $valid = str_contains($document, 'headerReference') || str_contains($document, 'footerReference');
        $dom = new \DOMDocument();
        $valid = $valid && @$dom->loadXML($document) === true;
        $zip->close();

        return $valid;
    }

    /**
     * El membrete usa "primera página distinta" cuando la sección de origen declara w:titlePg.
     */
    private function usesDifferentFirstPage(string $sourceDocument): bool
    {
        return preg_match('/<w:titlePg\b(?![^>]*w:val="(?:0|false|off)")[^>]*\/?>/', $sourceDocument) === 1;
    }

    /**
     * w:titlePg va antes de w:textDirection/w:bidi/w:rtlGutter/w:docGrid según el esquema de sectPr.
     */
    private function enableFirstPageHeader(string $document): string
    {
        return preg_replace_callback('/<w:sectPr\b[^>]*>.*?<\/w:sectPr>/s', function (array $match): string {
            $section = $match[0];
            if (str_contains($section, '<w:titlePg')) {
                return $section;
            }
            if (preg_match('/<w:(?:textDirection|bidi|rtlGutter|docGrid)\b/', $section, $next, PREG_OFFSET_CAPTURE)) {
                return substr($section, 0, $next[0][1]).'<w:titlePg/>'.substr($section, $next[0][1]);
            }

            return str_replace('</w:sectPr>', '<w:titlePg/></w:sectPr>', $section);
        }, $document) ?? $document;
    }

    private function copyEvenAndOddHeaders(ZipArchive $source, ZipArchive $target): void
    {
        $sourceSettings = $source->getFromName('word/settings.xml');
        $targetSettings = $target->getFromName('word/settings.xml');
        if (! is_string($sourceSettings) || ! is_string($targetSettings)
            || preg_match('/<w:evenAndOddHeaders\b(?![^>]*w:val="(?:0|false|off)")[^>]*\/?>/', $sourceSettings) !== 1
            || str_contains($targetSettings, '<w:evenAndOddHeaders')) {
            return;
        }

        foreach (['<w:bookFoldRevPrinting', '<w:bookFoldPrinting', '<w:bookFoldPrintingSheets', '<w:drawingGridHorizontalSpacing', '<w:characterSpacingControl', '<w:compat', '</w:settings>'] as $anchor) {
            $position = strpos($targetSettings, $anchor);
            if ($position !== false) {
                $this->put($target, 'word/settings.xml', substr($targetSettings, 0, $position).'<w:evenAndOddHeaders/>'.substr($targetSettings, $position));

                return;
            }
        }
    }

    /**
     * @return list<array{id: string, type: string, target: string}>
     */
    private function storyParts(ZipArchive $zip): array
    {
        $rels = $zip->getFromName('word/_rels/document.xml.rels');
        if (! is_string($rels)) {
            return [];
        }

        $parts = [];
        foreach ($this->relationships($rels) as $relationship) {
            $kind = $this->storyKind($relationship['type']);
            $target = ltrim($relationship['target'], '/');
            $target = str_starts_with($target, 'word/') ? substr($target, 5) : $target;
            if ($kind === null || (! str_starts_with($target, 'header') && ! str_starts_with($target, 'footer'))) {
                continue;
            }
            if ($zip->locateName('word/'.$target) === false) {
                continue;
            }

            $parts[] = [
                'id' => $relationship['id'],
                'type' => $relationship['type'],
                'target' => $target,
            ];
        }

        return $parts;
    }

    /**
     * @param  list<array{id: string, type: string, target: string}>  $parts
     */
    private function copyMissingStyles(ZipArchive $source, ZipArchive $target, array $parts): void
    {
        $sourceStyles = $source->getFromName('word/styles.xml');
        $targetStyles = $target->getFromName('word/styles.xml');
        if (! is_string($sourceStyles) || ! is_string($targetStyles)) {
            return;
        }

        $needed = [];
        foreach ($parts as $part) {
            $xml = $source->getFromName('word/'.$part['target']);
            if (! is_string($xml)) {
                continue;
            }
            preg_match_all('/w:pStyle w:val="([^"]+)"/', $xml, $matches);
            foreach ($matches[1] as $styleId) {
                $needed[$styleId] = true;
            }
        }

        $insert = '';
        foreach (array_keys($needed) as $styleId) {
            if (str_contains($targetStyles, 'w:styleId="'.$styleId.'"')) {
                continue;
            }
            if (! preg_match('/<w:style\b[^>]*w:styleId="'.preg_quote($styleId, '/').'".*?<\/w:style>/s', $sourceStyles, $match)) {
                continue;
            }
            $style = preg_replace('/<w:link\b[^>]*\/>/', '', $match[0]) ?? $match[0];
            $insert .= $style;
        }

        if ($insert === '') {
            return;
        }

        $this->put($target, 'word/styles.xml', str_replace('</w:styles>', $insert.'</w:styles>', $targetStyles));
    }

    /**
     * @param  list<string>  $mediaExtensions
     */
    private function copyStory(ZipArchive $source, ZipArchive $target, string $targetName, array &$mediaExtensions): void
    {
        $xml = $source->getFromName('word/'.$targetName);
        if (! is_string($xml)) {
            return;
        }

        $relsName = 'word/_rels/'.basename($targetName).'.rels';
        $rels = $source->getFromName($relsName);
        if (is_string($rels)) {
            $rels = $this->copyRelatedMedia($source, $target, $rels, $mediaExtensions);
            $this->put($target, $relsName, $rels);
        }

        $this->put($target, 'word/'.$targetName, $xml);
    }

    /**
     * @param  list<string>  $mediaExtensions
     */
    private function copyRelatedMedia(ZipArchive $source, ZipArchive $target, string $rels, array &$mediaExtensions): string
    {
        $index = 1;

        return preg_replace_callback('/Target="([^"]+)"/', function (array $match) use ($source, $target, &$index, &$mediaExtensions): string {
            $targetName = str_replace('\\', '/', $match[1]);
            if (! str_contains($targetName, 'media/')) {
                return $match[0];
            }

            $sourceName = 'word/'.ltrim(preg_replace('#^(\.\./)+#', '', $targetName), '/');
            $contents = $source->getFromName($sourceName);
            if (! is_string($contents)) {
                return $match[0];
            }

            $extension = strtolower(pathinfo($sourceName, PATHINFO_EXTENSION)) ?: 'png';
            do {
                $stored = 'word/media/letterhead-'.$index.'.'.$extension;
                $index++;
            } while ($target->locateName($stored) !== false);

            $this->put($target, $stored, $contents);
            $mediaExtensions[] = $extension;

            return 'Target="media/'.basename($stored).'"';
        }, $rels) ?? $rels;
    }

    /**
     * @param  array<string, string>  $relationMap
     */
    private function sectionMarkup(ZipArchive $source, array $relationMap): string
    {
        $document = $source->getFromName('word/document.xml');
        $markup = '';

        if (is_string($document)) {
            preg_match_all('/<w:(header|footer)Reference\b([^>]*)\/>/', $document, $matches, PREG_SET_ORDER);
            $seen = [];
            foreach ($matches as $match) {
                $type = $this->attribute($match[2], 'w:type');
                $sourceId = $this->attribute($match[2], 'r:id');
                $relationId = $relationMap[$sourceId] ?? null;
                if ($type === '' || $relationId === null || isset($seen[$match[1].$type])) {
                    continue;
                }
                $seen[$match[1].$type] = true;
                $markup .= '<w:'.$match[1].'Reference w:type="'.$type.'" r:id="'.$relationId.'"/>';
            }

            if (preg_match('/<w:pgMar\b[^>]*\/>/', $document, $margins)) {
                $markup .= $margins[0];
            }
        }

        return $markup;
    }

    private function attachStories(string $document, string $markup): string
    {
        if ($markup === '') {
            return $document;
        }

        $margins = '';
        if (preg_match('/<w:pgMar\b[^>]*\/>/', $markup, $match)) {
            $margins = $match[0];
            $markup = str_replace($margins, '', $markup);
        }

        $document = preg_replace_callback('/<w:sectPr\b([^>]*)>/', function (array $match) use ($markup): string {
            return '<w:sectPr'.$match[1].'>'.$markup;
        }, $document) ?? $document;

        if ($margins !== '') {
            $replaced = preg_replace('/<w:pgMar\b[^>]*\/>/', $margins, $document, -1, $count);
            $document = $count > 0 ? $replaced : $document;
        }

        return $document;
    }

    /**
     * Declara en una sola escritura los encabezados/pies y los tipos de imagen nuevos:
     * ZipArchive no devuelve los cambios pendientes al releer, así que dos escrituras se pisarían.
     *
     * @param  list<array{id: string, type: string, target: string}>  $parts
     * @param  list<string>  $mediaExtensions
     */
    private function ensureContentTypes(ZipArchive $target, array $parts, array $mediaExtensions): void
    {
        $types = $target->getFromName('[Content_Types].xml');
        if (! is_string($types)) {
            return;
        }

        $additions = '';
        foreach (array_unique($mediaExtensions) as $extension) {
            if (! str_contains($types, 'Extension="'.$extension.'"')) {
                $additions .= '<Default Extension="'.$extension.'" ContentType="'.$this->mimeFor($extension).'"/>';
            }
        }

        foreach ($parts as $part) {
            $name = '/word/'.$part['target'];
            if (str_contains($types, 'PartName="'.$name.'"')) {
                continue;
            }
            $kind = str_contains($part['type'], '/footer') ? 'footer' : 'header';
            $additions .= '<Override PartName="'.$name.'" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.'.$kind.'+xml"/>';
        }

        if ($additions === '') {
            return;
        }

        $this->put($target, '[Content_Types].xml', str_replace('</Types>', $additions.'</Types>', $types));
    }

    private function mimeFor(string $extension): string
    {
        return match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'bmp' => 'image/bmp',
            'webp' => 'image/webp',
            'tif', 'tiff' => 'image/tiff',
            'svg' => 'image/svg+xml',
            'emf' => 'image/x-emf',
            'wmf' => 'image/x-wmf',
            default => 'image/png',
        };
    }
    private function appendRelationship(string $rels, string $id, string $type, string $target): string
    {
        $node = '<Relationship Id="'.$id.'" Type="'.$type.'" Target="'.$target.'"/>';

        return str_replace('</Relationships>', $node.'</Relationships>', $rels);
    }

    private function nextRelationId(string $rels): int
    {
        preg_match_all('/Id="rId(\d+)"/', $rels, $matches);

        return $matches[1] === [] ? 1 : max(array_map('intval', $matches[1])) + 1;
    }

    /**
     * @return list<array{id: string, type: string, target: string}>
     */
    private function relationships(string $xml): array
    {
        $document = new \DOMDocument();
        if (@$document->loadXML($xml) !== true) {
            return [];
        }

        $items = [];
        foreach ($document->getElementsByTagName('Relationship') as $node) {
            $items[] = [
                'id' => $node->getAttribute('Id'),
                'type' => $node->getAttribute('Type'),
                'target' => $node->getAttribute('Target'),
            ];
        }

        return $items;
    }

    private function attribute(string $xml, string $name): string
    {
        preg_match('/'.preg_quote($name, '/').'="([^"]*)"/', $xml, $match);

        return $match[1] ?? '';
    }

    private function put(ZipArchive $zip, string $name, string $contents): void
    {
        if ($zip->locateName($name) !== false) {
            $zip->deleteName($name);
        }
        $zip->addFromString($name, $contents);
    }

    private function storyKind(string $type): ?string
    {
        foreach (['header', 'footer'] as $kind) {
            if (str_ends_with($type, '/'.$kind)) {
                return $kind;
            }
        }

        return null;
    }
}
