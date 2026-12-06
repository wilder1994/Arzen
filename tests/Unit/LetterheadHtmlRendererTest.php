<?php

namespace Tests\Unit;

use App\Services\LetterheadHtmlRenderer;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class LetterheadHtmlRendererTest extends TestCase
{
    public function test_renders_header_text_image_and_footer_page_fields(): void
    {
        $path = sys_get_temp_dir().'/arzen-letterhead-html-'.uniqid().'.docx';
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/xcAAn8B9x2XWAAAAABJRU5ErkJggg==');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('word/media/image1.png', $png);
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/header" Target="header1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>'
            .'</Relationships>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<w:body><w:sectPr>'
            .'<w:headerReference w:type="default" r:id="rId1"/>'
            .'<w:footerReference w:type="default" r:id="rId2"/>'
            .'</w:sectPr></w:body></w:document>');
        $zip->addFromString('word/_rels/header1.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image1.png"/>'
            .'</Relationships>');
        $zip->addFromString('word/header1.xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<w:hdr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            .'<w:tbl><w:tr><w:tc><w:tcPr><w:tcW w:w="5000" w:type="dxa"/></w:tcPr>'
            .'<w:p><w:r><w:drawing><wp:inline><wp:extent cx="2423160" cy="587972"/>'
            .'<a:graphic><a:graphicData><pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<pic:blipFill><a:blip r:embed="rId1"/></pic:blipFill></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p></w:tc>'
            .'<w:tc><w:tcPr><w:tcW w:w="4700" w:type="dxa"/></w:tcPr>'
            .'<w:p><w:pPr><w:jc w:val="right"/></w:pPr><w:r><w:rPr><w:b/><w:color w:val="2D76EB"/><w:sz w:val="15"/></w:rPr>'
            .'<w:t>PLATAFORMA DE GESTIÓN</w:t></w:r></w:p></w:tc></w:tr></w:tbl></w:hdr>');
        $zip->addFromString('word/footer1.xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:p><w:r><w:t xml:space="preserve">Página </w:t></w:r>'
            .'<w:r><w:fldChar w:fldCharType="begin"/></w:r>'
            .'<w:r><w:instrText xml:space="preserve"> PAGE </w:instrText></w:r>'
            .'<w:r><w:fldChar w:fldCharType="separate"/></w:r>'
            .'<w:r><w:t>1</w:t></w:r>'
            .'<w:r><w:fldChar w:fldCharType="end"/></w:r>'
            .'<w:r><w:t> de </w:t></w:r>'
            .'<w:r><w:fldChar w:fldCharType="begin"/></w:r>'
            .'<w:r><w:instrText xml:space="preserve"> NUMPAGES </w:instrText></w:r>'
            .'<w:r><w:fldChar w:fldCharType="separate"/></w:r>'
            .'<w:r><w:t>1</w:t></w:r>'
            .'<w:r><w:fldChar w:fldCharType="end"/></w:r>'
            .'</w:p></w:ftr>');
        $zip->close();

        $html = (new LetterheadHtmlRenderer())->render($path);

        $this->assertStringContainsString('PLATAFORMA DE GESTIÓN', $html['header']);
        $this->assertStringContainsString('data:image/png;base64,', $html['header']);
        $this->assertStringContainsString('text-align:right', $html['header']);
        $this->assertStringContainsString('{PAGE_NUM}', $html['footer']);
        $this->assertStringContainsString('{PAGE_COUNT}', $html['footer']);
        $this->assertStringNotContainsString('>1<', $html['footer']);

        @unlink($path);
    }
}
