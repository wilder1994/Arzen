<?php

namespace Tests\Unit;

use App\Services\LetterheadDocumentApplier;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class LetterheadDocumentApplierTest extends TestCase
{
    public function test_copies_the_uploaded_header_and_footer_onto_the_letter(): void
    {
        $directory = sys_get_temp_dir().'/arzen-letterhead-'.uniqid();
        mkdir($directory);
        $png = $directory.'/logo.png';
        file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/xcAAn8B9x2XWAAAAABJRU5ErkJggg=='));

        $letterhead = $directory.'/membrete.docx';
        $source = new PhpWord();
        $sourceSection = $source->addSection([
            'marginTop' => 1757,
            'marginRight' => 1247,
            'marginBottom' => 1304,
            'marginLeft' => 1247,
            'headerHeight' => 510,
            'footerHeight' => 510,
        ]);
        $header = $sourceSection->addHeader();
        $header->addImage($png, ['width' => 120, 'height' => 30]);
        $header->addText('PLATAFORMA DE GESTIÓN');
        $sourceSection->addFooter()->addText('Pie del membrete');
        $sourceSection->addText('vacio');
        IOFactory::createWriter($source, 'Word2007')->save($letterhead);

        $letter = $directory.'/carta.docx';
        $body = new PhpWord();
        $body->addSection()->addText('CUERPO DE LA CARTA');
        IOFactory::createWriter($body, 'Word2007')->save($letter);

        $applier = new LetterheadDocumentApplier();

        $this->assertTrue($applier->apply($letter, $letterhead));

        $zip = new ZipArchive();
        $zip->open($letter);
        $document = (string) $zip->getFromName('word/document.xml');
        $headerXml = (string) $zip->getFromName('word/header1.xml');
        $footerXml = (string) $zip->getFromName('word/footer1.xml');
        $media = false;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            if (str_contains((string) $zip->getNameIndex($index), 'word/media/letterhead-')) {
                $media = true;
            }
        }
        $zip->close();

        $this->assertStringContainsString('CUERPO DE LA CARTA', $document);
        $this->assertStringContainsString('w:headerReference', $document);
        $this->assertStringContainsString('w:footerReference', $document);
        $this->assertStringContainsString('w:left="1247"', $document);
        $this->assertStringContainsString('PLATAFORMA DE GESTIÓN', $headerXml);
        $this->assertStringContainsString('Pie del membrete', $footerXml);
        $this->assertTrue($media);
    }

    public function test_keeps_the_different_first_page_option_of_the_letterhead(): void
    {
        $directory = sys_get_temp_dir().'/arzen-letterhead-'.uniqid();
        mkdir($directory);

        $letterhead = $directory.'/membrete.docx';
        $source = new PhpWord();
        $sourceSection = $source->addSection(['differentFirstPageHeaderFooter' => true]);
        $sourceSection->addHeader('first')->addText('PRIMERA PAGINA');
        $sourceSection->addHeader()->addText('RESTO');
        $sourceSection->addFooter()->addText('Pie');
        $sourceSection->addText('vacio');
        IOFactory::createWriter($source, 'Word2007')->save($letterhead);

        $letter = $directory.'/carta.docx';
        $body = new PhpWord();
        $body->addSection()->addText('CUERPO');
        IOFactory::createWriter($body, 'Word2007')->save($letter);

        $this->assertTrue((new LetterheadDocumentApplier())->apply($letter, $letterhead));

        $zip = new ZipArchive();
        $zip->open($letter);
        $document = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertStringContainsString('w:titlePg', $document);
        $this->assertStringContainsString('w:type="first"', $document);
    }
}
