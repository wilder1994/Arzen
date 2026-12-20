<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Models\CompanySetting;
use App\Services\CompanyLetterheadService;
use App\Services\LetterheadDocumentApplier;
use App\Services\LetterheadHtmlRenderer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\Element\Section;

/**
 * Único mecanismo de membrete para todo documento generado (Word y PDF).
 *
 * Orden de preferencia: 1) el Word de membrete de Mi empresa copiado tal cual,
 * 2) las imágenes de encabezado/pie extraídas de ese Word, 3) un membrete de respaldo
 * con logo y datos de la empresa. Si un nivel falla se baja al siguiente, nunca queda en blanco.
 */
final class LetterheadBranding
{
    private const PAGE_WIDTH_CM = 21.59;

    private const BRANDING_HEIGHT_CM = 2.98;

    private bool $forceImages = false;

    private ?CompanySetting $company = null;

    public function __construct(
        private readonly CompanyLetterheadService $letterheadService,
        private readonly LetterheadDocumentApplier $applier,
        private readonly LetterheadHtmlRenderer $htmlRenderer,
        private readonly DocumentImageNormalizer $images,
    ) {
    }

    /**
     * Construye el Word llamando a $build (que debe guardar el archivo y marcar cada sección con brandSection)
     * y aplica el membrete. Si aplicar el Word de membrete falla, reconstruye con el respaldo.
     *
     * @param  callable(self): void  $build
     */
    public function buildWord(callable $build, string $outputPath): void
    {
        $this->forceImages = false;
        $build($this);

        $path = $this->documentPath();
        if ($path === null || ! $this->applier->canApply($path)) {
            return;
        }

        if ($this->applier->apply($outputPath, $path)) {
            return;
        }

        Log::warning('Membrete: se usa el membrete de respaldo porque no se pudo aplicar el Word de Mi empresa.');
        $this->forceImages = true;
        $build($this);
        $this->forceImages = false;
    }

    public function usesDocument(): bool
    {
        return ! $this->forceImages && $this->applier->canApply($this->documentPath());
    }

    public function brandSection(Section $section): void
    {
        if ($this->usesDocument()) {
            return;
        }

        $images = $this->letterheadImages();

        if ($images['header'] === null && $images['footer'] === null) {
            if ($this->hasConfiguredLetterhead()) {
                $this->addTextFallback($section);
            }

            return;
        }

        if ($images['header'] !== null) {
            $section->addHeader()->addWatermark($images['header'], $this->imageStyle('top'));
        }

        if ($images['footer'] !== null) {
            $section->addFooter()->addImage($images['footer'], $this->imageStyle('bottom'), true);
        }
    }

    /**
     * Membrete en HTML para vista previa o documentos de una sola página.
     *
     * @return array{header: string, footer: string}
     */
    public function html(): array
    {
        return $this->htmlForPage(1, 1);
    }

    /**
     * Membrete en HTML con los campos de paginación del Word ya resueltos para la página indicada.
     * dompdf no evalúa los campos PAGE/NUMPAGES de Word, por eso se sustituyen aquí.
     *
     * @return array{header: string, footer: string}
     */
    public function htmlForPage(int $page, int $totalPages): array
    {
        return $this->paginate($this->rawHtml(), $page, $totalPages);
    }

    /**
     * Un membrete por página (índice 0 = página 1) con "Página X de N" resuelto.
     *
     * @return list<array{header: string, footer: string}>
     */
    public function htmlForPages(int $totalPages): array
    {
        $markup = $this->rawHtml();
        $total = max(1, $totalPages);

        return array_map(fn (int $page): array => $this->paginate($markup, $page, $total), range(1, $total));
    }

    /**
     * @param  array{header: string, footer: string}  $markup
     * @return array{header: string, footer: string}
     */
    private function paginate(array $markup, int $page, int $totalPages): array
    {
        return [
            'header' => $this->resolvePagination($markup['header'], $page, $totalPages),
            'footer' => $this->resolvePagination($markup['footer'], $page, $totalPages),
        ];
    }

    private function resolvePagination(string $markup, int $page, int $totalPages): string
    {
        return str_replace(
            [LetterheadHtmlRenderer::PAGE_NUMBER_TOKEN, LetterheadHtmlRenderer::PAGE_COUNT_TOKEN],
            [(string) max(1, $page), (string) max(1, $totalPages)],
            $markup
        );
    }

    /**
     * @return array{header: string, footer: string}
     */
    private function rawHtml(): array
    {
        $markup = $this->htmlRenderer->render($this->documentPath());
        if ($markup['header'] !== '' || $markup['footer'] !== '') {
            return $markup;
        }

        $images = $this->letterheadImages();
        if ($images['header'] !== null || $images['footer'] !== null) {
            return [
                'header' => $images['header'] ? $this->imageTag($images['header']) : '',
                'footer' => $images['footer'] ? $this->imageTag($images['footer']) : '',
            ];
        }

        return $this->hasConfiguredLetterhead()
            ? $this->textFallbackHtml()
            : ['header' => '', 'footer' => ''];
    }

    /**
     * El respaldo de texto solo aplica si la empresa configuró un membrete que no se pudo usar;
     * quien imprime en papel membretado sin cargar archivo no recibe encabezados inesperados.
     */
    private function hasConfiguredLetterhead(): bool
    {
        return $this->company()->usesCustomBranding()
            && $this->company()->letterhead_file_id !== null;
    }

    public function documentPath(): ?string
    {
        if (! $this->company()->usesCustomBranding()) {
            return null;
        }

        $file = $this->company()->letterheadFile;
        if (! $file) {
            return null;
        }

        if (! Storage::disk($file->disk)->exists($file->path)) {
            Log::warning('Membrete: el archivo configurado en Mi empresa no existe en disco.', ['file_id' => $file->id]);

            return null;
        }

        return Storage::disk($file->disk)->path($file->path);
    }

    /**
     * @return array{header: ?string, footer: ?string}
     */
    private function letterheadImages(): array
    {
        if (! $this->company()->usesCustomBranding()) {
            return ['header' => null, 'footer' => null];
        }

        $images = $this->letterheadService->imagesFor($this->company());

        return [
            'header' => $this->images->normalize($images['header']),
            'footer' => $this->images->normalize($images['footer']),
        ];
    }

    private function addTextFallback(Section $section): void
    {
        $company = $this->company();
        $header = $section->addHeader();
        $logo = $this->images->normalize($company->logoPath());

        if ($logo !== null) {
            $header->addImage($logo, ['height' => 42, 'alignment' => 'left']);
        }
        if (filled($company->legal_name)) {
            $header->addText($this->upper((string) $company->legal_name), ['bold' => true, 'size' => 11], ['spaceAfter' => 0]);
        }
        if (filled($company->nit)) {
            $header->addText('NIT: '.$company->nit, ['size' => 9], ['spaceAfter' => 0]);
        }

        $footerLine = collect([$company->address, $company->city, $company->phone, $company->email])
            ->filter(fn ($value) => filled($value))
            ->implode(' · ');
        if ($footerLine !== '') {
            $section->addFooter()->addText($footerLine, ['size' => 8], ['alignment' => 'center']);
        }
    }

    /**
     * @return array{header: string, footer: string}
     */
    private function textFallbackHtml(): array
    {
        $company = $this->company();
        $logo = $this->images->dataUri($company->logoPath());

        $header = '';
        if ($logo !== null) {
            $header .= '<img src="'.e($logo).'" alt="" style="height:44px;width:auto;display:block;">';
        }
        if (filled($company->legal_name)) {
            $header .= '<div style="font-weight:bold;font-size:11pt;">'.e($this->upper((string) $company->legal_name)).'</div>';
        }
        if (filled($company->nit)) {
            $header .= '<div style="font-size:9pt;">NIT: '.e((string) $company->nit).'</div>';
        }

        $footer = collect([$company->address, $company->city, $company->phone, $company->email])
            ->filter(fn ($value) => filled($value))
            ->implode(' · ');

        return [
            'header' => $header,
            'footer' => $footer !== '' ? '<div style="font-size:8pt;text-align:center;">'.e($footer).'</div>' : '',
        ];
    }

    private function imageTag(string $path): string
    {
        $uri = $this->images->dataUri($path);

        return $uri ? '<img src="'.e($uri).'" alt="" style="max-width:100%;height:auto;">' : '';
    }

    /**
     * @return array<string, mixed>
     */
    private function imageStyle(string $verticalPosition): array
    {
        return [
            'width' => (self::PAGE_WIDTH_CM / 2.54) * 72,
            'height' => (self::BRANDING_HEIGHT_CM / 2.54) * 72,
            'marginLeft' => 0,
            'marginTop' => 0,
            'positioning' => 'absolute',
            'posHorizontal' => 'left',
            'posHorizontalRel' => 'page',
            'posVertical' => $verticalPosition,
            'posVerticalRel' => 'page',
            'wrappingStyle' => 'behind',
        ];
    }

    private function company(): CompanySetting
    {
        return $this->company ??= CompanySetting::current();
    }

    private function upper(string $value): string
    {
        return function_exists('mb_strtoupper') ? mb_strtoupper($value, 'UTF-8') : strtoupper($value);
    }
}
