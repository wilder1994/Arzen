<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Formats\MonthlyWeaponReviewQueryService;
use App\Services\Formats\MonthlyWeaponReviewRowMapper;
use App\Services\Formats\MonthlyWeaponReviewSpreadsheetExporter;
use App\Services\Revista\RevistaWeaponListQuery;
use App\Services\RevistaArmasScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga del formato Excel de la revista mensual desde Revista armas (vacío o con las armas del listado).
 */
class RevistaFormatoController extends Controller
{
    private const MAX_WEAPONS = 1000;

    public function __construct(
        private readonly MonthlyWeaponReviewQueryService $queryService,
        private readonly MonthlyWeaponReviewRowMapper $rowMapper,
        private readonly MonthlyWeaponReviewSpreadsheetExporter $exporter,
        private readonly RevistaWeaponListQuery $listQuery,
        private readonly RevistaArmasScopeService $scopeService,
    ) {
        $this->middleware(['auth', 'revista.staff']);
    }

    public function empty(): StreamedResponse
    {
        return $this->exporter->stream(MonthlyWeaponReviewSpreadsheetExporter::downloadFilename());
    }

    public function data(Request $request): StreamedResponse|RedirectResponse
    {
        $request->validate([
            'weapon_ids' => ['nullable', 'array'],
            'weapon_ids.*' => ['integer', 'min:1'],
        ]);

        $staff = $request->user();
        $ids = collect($request->input('weapon_ids', []))->map(fn ($id) => (int) $id)->filter()->unique()->values();

        $allowed = $this->listQuery
            ->build($staff, $this->listQuery->filtersFrom($request), [])
            ->when($ids->isNotEmpty(), fn ($query) => $query->whereIn('weapons.id', $ids->all()))
            ->limit(self::MAX_WEAPONS)
            ->pluck('weapons.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $weapons = $this->queryService->weaponsByIds($staff, $allowed);

        if ($weapons->isEmpty()) {
            return redirect()
                ->route('revista-armas.index')
                ->with('status', __('No hay armas para generar el Excel con los filtros actuales.'));
        }

        return $this->exporter->stream(
            MonthlyWeaponReviewSpreadsheetExporter::downloadFilename(),
            $this->exporter->pagesFromWeapons($weapons, $this->rowMapper),
        );
    }
}
