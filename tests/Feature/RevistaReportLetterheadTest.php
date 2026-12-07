<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\File;
use App\Services\Documents\LetterheadBranding;
use App\Services\Revista\RevistaReportWordBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;
use ZipArchive;

class RevistaReportLetterheadTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->registerLetterhead();
    }

    public function test_word_report_declares_letterhead_parts_even_when_photos_are_jpeg_and_letterhead_is_png(): void
    {
        $output = Storage::disk('local')->path('tmp/informe.docx');
        app(RevistaReportWordBuilder::class)->build($this->rows(6), $output, 'diciembre de 2026', 'Campo', now());

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($output) === true);
        $document = (string) $zip->getFromName('word/document.xml');
        $types = (string) $zip->getFromName('[Content_Types].xml');
        $zip->close();

        $this->assertSame(2, preg_match_all('/<w:sectPr\b/', $document), 'Cada página del informe es una sección.');
        $this->assertSame(2, preg_match_all('/<w:headerReference\b/', $document));
        $this->assertSame(2, preg_match_all('/<w:footerReference\b/', $document));
        $this->assertStringContainsString('PartName="/word/header1.xml"', $types);
        $this->assertStringContainsString('PartName="/word/footer1.xml"', $types);
        $this->assertStringContainsString('Extension="png"', $types);
        $this->assertStringContainsString('Extension="jpg"', $types);
    }

    public function test_pdf_branding_resolves_page_numbers_for_each_page(): void
    {
        $pages = app(LetterheadBranding::class)->htmlForPages(3);

        $this->assertCount(3, $pages);
        foreach ($pages as $index => $page) {
            $footer = strip_tags($page['footer']);
            $this->assertStringNotContainsString('{PAGE_NUM}', $page['footer']);
            $this->assertStringNotContainsString('{PAGE_COUNT}', $page['footer']);
            $this->assertMatchesRegularExpression('/gina\s*'.($index + 1).'\s*de\s*3/u', preg_replace('/\s+/u', ' ', $footer) ?? '');
        }
    }

    public function test_single_page_preview_never_shows_raw_page_tokens(): void
    {
        $markup = app(LetterheadBranding::class)->html();

        $this->assertStringNotContainsString('{PAGE_NUM}', $markup['footer']);
        $this->assertStringNotContainsString('{PAGE_COUNT}', $markup['footer']);
    }

    private function registerLetterhead(): void
    {
        $directory = sys_get_temp_dir().'/arzen-lh-'.uniqid();
        mkdir($directory);
        $png = $directory.'/logo.png';
        file_put_contents($png, $this->pngBytes());

        $source = new PhpWord();
        $section = $source->addSection(['marginTop' => 1757, 'marginRight' => 1247, 'marginBottom' => 1304, 'marginLeft' => 1247, 'headerHeight' => 510, 'footerHeight' => 510]);
        $section->addHeader()->addImage($png, ['width' => 120, 'height' => 30]);
        $section->addFooter()->addPreserveText('Página {PAGE} de {NUMPAGES}');
        $section->addText('vacio');
        $path = $directory.'/membrete.docx';
        IOFactory::createWriter($source, 'Word2007')->save($path);

        Storage::disk('local')->put('company/membrete.docx', (string) file_get_contents($path));
        $file = File::create([
            'disk' => 'local', 'path' => 'company/membrete.docx', 'original_name' => 'membrete.docx',
            'mime_type' => 'application/octet-stream', 'size' => 10, 'checksum' => 'lh', 'uploaded_by' => null,
        ]);
        CompanySetting::firstOrCreateSingleton()->update(['legal_name' => 'Arzen', 'letterhead_file_id' => $file->id]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(int $count): array
    {
        $image = imagecreatetruecolor(40, 30);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 200, 100, 50));
        $jpeg = Storage::disk('local')->path('tmp/photo.jpg');
        @mkdir(dirname($jpeg), 0777, true);
        imagejpeg($image, $jpeg);
        imagedestroy($image);

        return array_map(fn (int $index): array => [
            'post' => 'Puesto '.$index,
            'worker' => 'Trabajador '.$index,
            'title' => 'Arma',
            'detail' => 'Detalle',
            'client' => 'Cliente',
            'photos' => array_map(fn (string $label): array => ['label' => $label, 'path' => $jpeg, 'src' => null], ['a', 'b', 'c', 'd', 'e']),
        ], range(1, $count));
    }

    private function pngBytes(): string
    {
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/xcAAn8B9x2XWAAAAABJRU5ErkJggg==');
    }
}
