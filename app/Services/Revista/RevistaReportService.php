<?php

declare(strict_types=1);

namespace App\Services\Revista;

use App\Models\AuditLog;
use App\Models\File;
use App\Models\RevistaReport;
use App\Models\User;
use App\Models\Weapon;
use App\Services\Documents\DocumentImageNormalizer;
use App\Services\Documents\LetterheadBranding;
use App\Support\RevistaWeaponPhotoSlots;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Throwable;

/**
 * Informe de revista con membrete: puesto, trabajador y las cinco fotos en una fila,
 * cuatro armas por hoja, en PDF y Word.
 */
final class RevistaReportService
{
    public const WEAPONS_PER_PAGE = 4;

    private const PHOTO_EDGE_PX = 560;

    public function __construct(
        private readonly LetterheadBranding $branding,
        private readonly DocumentImageNormalizer $images,
        private readonly RevistaReportWordBuilder $wordBuilder,
    ) {
    }

    /**
     * @param  Collection<int, Weapon>  $weapons
     */
    public function generate(User $generator, ?User $fieldUser, Collection $weapons): RevistaReport
    {
        $report = RevistaReport::create([
            'field_user_id' => $fieldUser?->id,
            'generated_by' => $generator->id,
            'period' => now()->format('Y-m'),
            'weapon_ids' => $weapons->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'weapons_count' => $weapons->count(),
        ]);

        return $this->ensureFiles($report);
    }

    /**
     * Elimina el informe con sus archivos PDF y Word. No revierte fotos oficiales ni impronta.
     */
    public function delete(RevistaReport $report, ?User $actor = null, string $reason = 'delete'): void
    {
        $report->loadMissing(['pdfFile', 'docxFile']);
        $files = array_values(array_filter([$report->pdfFile, $report->docxFile]));

        DB::transaction(function () use ($report, $files, $actor, $reason): void {
            AuditLog::create([
                'user_id' => $actor?->id,
                'action' => 'delete_revista_report',
                'auditable_type' => RevistaReport::class,
                'auditable_id' => $report->id,
                'before' => [
                    'period' => $report->period,
                    'field_user_id' => $report->field_user_id,
                    'weapon_ids' => $report->weapon_ids,
                    'weapons_count' => $report->weapons_count,
                ],
                'after' => ['reason' => $reason],
            ]);

            $report->delete();

            foreach ($files as $file) {
                $file->delete();
            }
        });

        foreach ($files as $file) {
            Storage::disk($file->disk)->delete($file->path);
        }

        Storage::disk('local')->deleteDirectory('revista/informes/'.$report->id);
    }

    /**
     * Genera los archivos que falten; un fallo en un formato no impide el otro.
     */
    public function ensureFiles(RevistaReport $report): RevistaReport
    {
        if (! $this->fileExists($report->pdfFile)) {
            $this->attempt($report, 'pdf', fn () => $this->storeFile($report, 'pdf', $this->renderPdf($report)));
        }

        if (! $this->fileExists($report->docxFile)) {
            $this->attempt($report, 'docx', fn () => $this->storeDocx($report));
        }

        return $report->refresh()->load(['pdfFile', 'docxFile']);
    }

    /**
     * @return list<array{weapon: Weapon, post: ?string, worker: ?string, client: ?string, title: string, detail: string, photos: list<array{label: string, path: ?string}>}>
     */
    public function rowsFor(RevistaReport $report): array
    {
        $ids = array_map('intval', (array) $report->weapon_ids);
        $weapons = Weapon::query()
            ->with(['photos.file', 'activeClientAssignment.client', 'activePostAssignment.post', 'activeWorkerAssignment.worker'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int $id) => $weapons->get($id))
            ->filter()
            ->map(fn (Weapon $weapon) => $this->rowFor($weapon))
            ->values()
            ->all();
    }

    public function periodLabel(RevistaReport $report): string
    {
        return \Carbon\Carbon::createFromFormat('Y-m', $report->period)->locale('es')->translatedFormat('F \d\e Y');
    }

    public function fileName(RevistaReport $report, string $extension): string
    {
        return 'informe_revista_'.$report->period.'_'.$report->id.'.'.$extension;
    }

    private function renderPdf(RevistaReport $report): string
    {
        $rows = $this->rowsFor($report);
        $pages = array_chunk(array_map(fn (array $row) => $this->withDataUris($row), $rows), self::WEAPONS_PER_PAGE);

        $html = View::make('revista-armas.report-pdf', [
            'brandings' => $this->branding->htmlForPages(count($pages)),
            'periodLabel' => $this->periodLabel($report),
            'fieldUser' => $report->fieldUser,
            'generatedAt' => $report->created_at ?? now(),
            'count' => count($rows),
            'pages' => $pages,
        ])->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * @param  array{weapon: Weapon, post: ?string, worker: ?string, client: ?string, title: string, detail: string, photos: list<array{label: string, path: ?string}>}  $row
     * @return array<string, mixed>
     */
    private function withDataUris(array $row): array
    {
        $row['photos'] = array_map(fn (array $photo) => [
            'label' => $photo['label'],
            'src' => $this->images->dataUri($photo['path']),
        ], $row['photos']);

        return $row;
    }

    private function storeDocx(RevistaReport $report): void
    {
        $rows = $this->rowsFor($report);
        $directory = 'revista/informes/'.$report->id;
        $path = $directory.'/'.$this->fileName($report, 'docx');
        Storage::disk('local')->makeDirectory($directory);

        $this->wordBuilder->build(
            $rows,
            Storage::disk('local')->path($path),
            $this->periodLabel($report),
            $report->fieldUser?->name,
            $report->created_at ?? now(),
        );

        $this->registerFile($report, 'docx', $path, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }

    private function storeFile(RevistaReport $report, string $format, string $contents): void
    {
        $directory = 'revista/informes/'.$report->id;
        $path = $directory.'/'.$this->fileName($report, $format);
        Storage::disk('local')->put($path, $contents);

        $this->registerFile($report, $format, $path, 'application/pdf');
    }

    private function registerFile(RevistaReport $report, string $format, string $path, string $mime): void
    {
        $absolute = Storage::disk('local')->path($path);
        $file = File::create([
            'disk' => 'local',
            'path' => $path,
            'original_name' => $this->fileName($report, $format),
            'mime_type' => $mime,
            'size' => (int) Storage::disk('local')->size($path),
            'checksum' => hash_file('sha256', $absolute),
            'uploaded_by' => $report->generated_by,
        ]);

        $report->update([$format === 'pdf' ? 'pdf_file_id' : 'docx_file_id' => $file->id]);
    }

    private function attempt(RevistaReport $report, string $format, callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            Log::warning('Informe de revista: no se pudo generar el archivo.', [
                'report_id' => $report->id,
                'format' => $format,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function fileExists(?File $file): bool
    {
        return $file !== null && Storage::disk($file->disk)->exists($file->path);
    }

    /**
     * @return array{weapon: Weapon, post: ?string, worker: ?string, client: ?string, title: string, detail: string, photos: list<array{label: string, path: ?string}>}
     */
    private function rowFor(Weapon $weapon): array
    {
        $official = $weapon->photos->keyBy('description');

        return [
            'weapon' => $weapon,
            'post' => $weapon->activePostAssignment?->post?->name,
            'worker' => $weapon->activeWorkerAssignment?->worker?->name,
            'client' => $weapon->activeClientAssignment?->client?->name,
            'title' => trim(implode(' ', array_filter([$weapon->weapon_type, $weapon->brand]))),
            'detail' => trim(implode(' · ', array_filter([
                $weapon->serial_number ? __('Serie').' '.$weapon->serial_number : null,
                $weapon->caliber ? __('Calibre').' '.$weapon->caliber : null,
            ]))),
            'photos' => collect(RevistaWeaponPhotoSlots::descriptions())
                ->map(fn (string $label, string $description) => [
                    'label' => $label,
                    'path' => $this->images->resized(
                        $this->images->pathForFile($official->get($description)?->file),
                        self::PHOTO_EDGE_PX,
                    ),
                ])
                ->values()
                ->all(),
        ];
    }
}
