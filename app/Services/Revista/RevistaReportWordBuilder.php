<?php

declare(strict_types=1);

namespace App\Services\Revista;

use App\Services\Documents\DocumentImageNormalizer;
use App\Services\Documents\LetterheadBranding;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\File as FileFacade;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\Style\Language;

final class RevistaReportWordBuilder
{
    private const SECTION_STYLE = [
        'pageSizeW' => 12240,
        'pageSizeH' => 15840,
        'marginTop' => 1701,
        'marginRight' => 850,
        'marginBottom' => 1418,
        'marginLeft' => 850,
    ];

    private const PHOTO_WIDTH_CM = 3.45;

    private const PHOTO_HEIGHT_CM = 2.6;

    private const CELL_WIDTH_CM = 3.7;

    public function __construct(
        private readonly LetterheadBranding $branding,
        private readonly DocumentImageNormalizer $images,
    ) {
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function build(array $rows, string $outputPath, string $periodLabel, ?string $fieldUserName, CarbonInterface $generatedAt): void
    {
        FileFacade::ensureDirectoryExists(dirname($outputPath));

        $this->branding->buildWord(function () use ($rows, $outputPath, $periodLabel, $fieldUserName, $generatedAt): void {
            Settings::setOutputEscapingEnabled(true);

            $phpWord = new PhpWord();
            $phpWord->setDefaultFontName('Arial');
            $phpWord->setDefaultFontSize(9);
            $phpWord->getSettings()->setThemeFontLang(
                (new Language(Language::ES_ES))->setLangId(Language::ES_ES_ID)->setEastAsia('es-ES')->setBidirectional('es-ES')
            );

            $pages = array_chunk($rows, RevistaReportService::WEAPONS_PER_PAGE);
            if ($pages === []) {
                $pages = [[]];
            }

            foreach ($pages as $index => $page) {
                $section = $phpWord->addSection(self::SECTION_STYLE);
                $this->branding->brandSection($section);

                if ($index === 0) {
                    $this->addHeading($section, $periodLabel, $fieldUserName, $generatedAt, count($rows));
                }

                foreach ($page as $row) {
                    $this->addWeaponBlock($section, $row);
                }
            }

            IOFactory::createWriter($phpWord, 'Word2007')->save($outputPath);
        }, $outputPath);
    }

    private function addHeading(Section $section, string $periodLabel, ?string $fieldUserName, CarbonInterface $generatedAt, int $count): void
    {
        $section->addText(
            'REVISTA DE ARMAMENTO — '.mb_strtoupper($periodLabel, 'UTF-8'),
            ['bold' => true, 'size' => 12],
            ['spaceAfter' => 40]
        );
        $section->addText(
            implode(' · ', array_filter([
                $fieldUserName ? __('Usuario de campo').': '.$fieldUserName : null,
                __('Fecha').': '.$generatedAt->format('d/m/Y'),
                __('Armas').': '.$count,
            ])),
            ['size' => 8, 'color' => '444444'],
            ['spaceAfter' => 160]
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function addWeaponBlock(Section $section, array $row): void
    {
        $section->addText(
            __('Puesto').': '.($row['post'] ?: '—').'   |   '.__('Trabajador').': '.($row['worker'] ?: '—'),
            ['bold' => true, 'size' => 9],
            ['spaceBefore' => 120, 'spaceAfter' => 0, 'keepNext' => true]
        );
        $section->addText(
            implode(' · ', array_filter([$row['title'], $row['detail'], $row['client']])),
            ['size' => 8, 'color' => '444444'],
            ['spaceAfter' => 40, 'keepNext' => true]
        );

        $table = $section->addTable([
            'alignment' => JcTable::CENTER,
            'layout' => 'fixed',
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMargin' => 0,
        ]);
        $table->addRow($this->cmToTwip(self::PHOTO_HEIGHT_CM + 0.45));

        foreach ($row['photos'] as $photo) {
            $cell = $table->addCell($this->cmToTwip(self::CELL_WIDTH_CM), ['valign' => 'center']);
            $this->addPhoto($cell, $photo['path']);
            $cell->addText($photo['label'], ['size' => 7], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        }
    }

    private function addPhoto(object $cell, ?string $path): void
    {
        $style = [
            'width' => $this->cmToPt(self::PHOTO_WIDTH_CM),
            'height' => $this->cmToPt(self::PHOTO_HEIGHT_CM),
            'alignment' => Jc::CENTER,
        ];

        try {
            $cell->addImage($path ?: $this->images->blankImage(), $style);
        } catch (\Throwable) {
            $cell->addImage($this->images->blankImage(), $style);
        }
    }

    private function cmToTwip(float $cm): int
    {
        return (int) round(Converter::cmToTwip($cm));
    }

    private function cmToPt(float $cm): float
    {
        return ($cm / 2.54) * 72;
    }
}
