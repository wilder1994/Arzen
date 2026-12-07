<?php

declare(strict_types=1);

namespace App\Services\Revista;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Excel de cumplimiento: resumen por usuario de campo, detalle por arma y validación por puesto.
 */
final class RevistaComplianceExport
{
    private const GREEN = 'C6EFCE';

    private const YELLOW = 'FFEB9C';

    private const RED = 'FFC7CE';

    private const GRAY = 'E5E7EB';

    public function __construct(private readonly RevistaComplianceService $compliance)
    {
    }

    /**
     * @param  array<string, mixed>  $report  resultado de RevistaComplianceService::report()
     */
    public function build(array $report, string $periodLabel): Spreadsheet
    {
        $userLabels = $this->compliance->statusLabels();
        $weaponLabels = $this->compliance->weaponStatusLabels();

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setTitle('Cumplimiento de revistas '.$report['period']);

        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Resumen por usuario');
        $this->fill($summary, [
            ['Periodo', 'Usuario de campo', 'Responsable', 'Programación', 'Armas', 'Fotos aceptadas', 'En revisión', 'Sin fotos', '% cumplimiento', 'PDF entregado', 'Estado'],
            ...$report['users']->map(fn (array $row): array => [
                $periodLabel,
                $row['user']->name,
                (string) $row['owner'],
                $row['schedule'],
                $row['total'],
                $row['accepted'],
                $row['review'],
                $row['missing'],
                $row['percent'] / 100,
                $row['delivered'] ? 'Sí' : 'No',
                $userLabels[$row['status']] ?? $row['status'],
            ])->all(),
        ], 11, ['I' => '0%'], 11, fn (array $values): ?string => $this->userColor($values[10] ?? '', $userLabels));

        $detail = $spreadsheet->createSheet();
        $detail->setTitle('Detalle por arma');
        $this->fill($detail, [
            ['Periodo', 'Cliente', 'Puesto', 'Arma (código)', 'Serie', 'Tipo', 'Calibre', 'Usuario de campo', 'Responsable', 'Estado de la revista'],
            ...$report['weapons']->map(fn (array $row): array => [
                $periodLabel,
                $row['client'],
                $row['post'],
                $row['internal_code'],
                $row['serial'],
                $row['type'],
                $row['caliber'],
                $row['field_user'],
                $row['responsible'],
                $weaponLabels[$row['status']] ?? $row['status'],
            ])->all(),
        ], 10, [], 10, fn (array $values): ?string => $this->weaponColor($values[9] ?? '', $weaponLabels));

        $posts = $spreadsheet->createSheet();
        $posts->setTitle('Validación por puesto');
        $this->fill($posts, [
            ['Periodo', 'Cliente', 'Puesto', 'Armas', 'Cumplidas', 'En revisión', 'Sin fotos', 'Estado'],
            ...$report['posts']->map(fn (array $row): array => [
                $periodLabel,
                $row['client'],
                $row['post'],
                $row['weapons'],
                $row['accepted'],
                $row['review'],
                $row['missing'],
                $userLabels[$row['status']] ?? $row['status'],
            ])->all(),
        ], 8, [], 8, fn (array $values): ?string => $this->userColor($values[7] ?? '', $userLabels));

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function write(Spreadsheet $spreadsheet, string $path): void
    {
        (new Xlsx($spreadsheet))->save($path);
    }

    /**
     * @param  list<list<mixed>>  $rows
     * @param  array<string, string>  $formats  columna => formato numérico
     * @param  callable(array<int, mixed>): ?string  $colorFor  color de relleno de la columna de estado
     */
    private function fill(Worksheet $sheet, array $rows, int $columns, array $formats, int $statusColumn, callable $colorFor): void
    {
        $sheet->fromArray($rows, null, 'A1', true);

        $lastLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columns);
        $lastRow = max(count($rows), 1);

        $header = $sheet->getStyle('A1:'.$lastLetter.'1');
        $header->getFont()->setBold(true);
        $header->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::GRAY);
        $header->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);

        foreach ($formats as $letter => $format) {
            $sheet->getStyle($letter.'2:'.$letter.$lastRow)->getNumberFormat()->setFormatCode($format);
        }

        for ($index = 2; $index <= $lastRow; $index++) {
            $values = $rows[$index - 1] ?? [];
            $color = $colorFor($values);
            if ($color === null) {
                continue;
            }
            $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($statusColumn);
            $sheet->getStyle($letter.$index)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
            $sheet->getStyle($letter.$index)->getFont()->setBold(true);
        }

        for ($column = 1; $column <= $columns; $column++) {
            $sheet->getColumnDimensionByColumn($column)->setAutoSize(true);
        }

        $sheet->setAutoFilter('A1:'.$lastLetter.$lastRow);
        $sheet->freezePane('A2');
    }

    /**
     * @param  array<string, string>  $labels
     */
    private function userColor(string $label, array $labels): ?string
    {
        return match ($label) {
            $labels[RevistaComplianceService::USER_COMPLETE] => self::GREEN,
            $labels[RevistaComplianceService::USER_PARTIAL] => self::YELLOW,
            $labels[RevistaComplianceService::USER_NONE] => self::RED,
            $labels[RevistaComplianceService::USER_NOT_DUE], $labels[RevistaComplianceService::USER_NO_WEAPONS] => self::GRAY,
            default => null,
        };
    }

    /**
     * @param  array<string, string>  $labels
     */
    private function weaponColor(string $label, array $labels): ?string
    {
        return match ($label) {
            $labels[RevistaComplianceService::WEAPON_ACCEPTED] => self::GREEN,
            $labels[RevistaComplianceService::WEAPON_REVIEW] => self::YELLOW,
            $labels[RevistaComplianceService::WEAPON_MISSING] => self::RED,
            default => null,
        };
    }
}
