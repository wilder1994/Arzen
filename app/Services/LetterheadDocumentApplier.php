<?php

namespace App\Services;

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

    public function apply(string $documentPath, string $letterheadPath): bool
    {
        if (! $this->canApply($letterheadPath) || ! is_file($documentPath)) {
            return false;
        }

        $source = new ZipArchive();
        $target = new ZipArchive();

        if ($source->open($letterheadPath) !== true || $target->open($documentPath) !== true) {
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

        foreach ($parts as $part) {
            $relationMap[$part['id']] = 'rId'.$nextRelationId;
            $nextRelationId++;
            $this->copyStory($source, $target, $part['target']);
            $documentRels = $this->appendRelationship(
                $documentRels,
                $relationMap[$part['id']],
                $part['type'],
                $part['target']
            );
        }

        $document = $this->attachStories($document, $this->sectionMarkup($source, $relationMap));
        $this->copyMissingStyles($source, $target, $parts);

        $this->put($target, 'word/_rels/document.xml.rels', $documentRels);
        $this->put($target, 'word/document.xml', $document);
        $this->ensureContentTypes($target, $parts);
        $this->enableFieldUpdates($target);

        $source->close();
        $target->close();

        return true;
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

    private function copyStory(ZipArchive $source, ZipArchive $target, string $targetName): void
    {
        $xml = $source->getFromName('word/'.$targetName);
        if (! is_string($xml)) {
            return;
        }

        $relsName = 'word/_rels/'.basename($targetName).'.rels';
        $rels = $source->getFromName($relsName);
        if (is_string($rels)) {
            $rels = $this->copyRelatedMedia($source, $target, $rels);
            $this->put($target, $relsName, $rels);
        }

        $this->put($target, 'word/'.$targetName, $xml);
    }

    private function copyRelatedMedia(ZipArchive $source, ZipArchive $target, string $rels): string
    {
        $index = 1;

        return preg_replace_callback('/Target="([^"]+)"/', function (array $match) use ($source, $target, &$index): string {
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
            $this->ensureDefaultContentType($target, $extension);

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
            foreach ($matches as $match) {
                $type = $this->attribute($match[2], 'w:type');
                $sourceId = $this->attribute($match[2], 'r:id');
                $relationId = $relationMap[$sourceId] ?? null;
                if ($type === '' || $relationId === null) {
                    continue;
                }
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
     * @param  list<array{id: string, type: string, target: string}>  $parts
     */
    private function ensureContentTypes(ZipArchive $target, array $parts): void
    {
        $types = $target->getFromName('[Content_Types].xml');
        if (! is_string($types)) {
            return;
        }

        foreach ($parts as $part) {
            $name = '/word/'.$part['target'];
            if (str_contains($types, 'PartName="'.$name.'"')) {
                continue;
            }
            $kind = str_contains($part['type'], '/footer') ? 'footer' : 'header';
            $types = str_replace(
                '</Types>',
                '<Override PartName="'.$name.'" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.'.$kind.'+xml"/></Types>',
                $types
            );
        }

        $this->put($target, '[Content_Types].xml', $types);
    }

    private function ensureDefaultContentType(ZipArchive $target, string $extension): void
    {
        $types = $target->getFromName('[Content_Types].xml');
        if (! is_string($types) || str_contains($types, 'Extension="'.$extension.'"')) {
            return;
        }

        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'bmp' => 'image/bmp',
            default => 'image/png',
        };

        $this->put(
            $target,
            '[Content_Types].xml',
            str_replace('</Types>', '<Default Extension="'.$extension.'" ContentType="'.$mime.'"/></Types>', $types)
        );
    }

    private function enableFieldUpdates(ZipArchive $target): void
    {
        $settings = $target->getFromName('word/settings.xml');
        if (! is_string($settings) || str_contains($settings, '<w:updateFields')) {
            return;
        }

        $updated = preg_replace('/<w:settings\b([^>]*)>/', '<w:settings$1><w:updateFields w:val="true"/>', $settings, 1);
        if (is_string($updated)) {
            $this->put($target, 'word/settings.xml', $updated);
        }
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
