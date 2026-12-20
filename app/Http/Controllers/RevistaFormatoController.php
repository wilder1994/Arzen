<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Weapon;
use App\Services\Formats\MonthlyWeaponReviewQueryService;
use App\Services\Formats\MonthlyWeaponReviewRowMapper;
use App\Services\Formats\MonthlyWeaponReviewSpreadsheetExporter;
use App\Services\Revista\RevistaWeaponListQuery;
use App\Services\RevistaArmasScopeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga del formato Excel de la revista mensual desde Revista armas (vacío o con las armas del listado).
 */
class RevistaFormatoController extends Controller
{
    private const MAX_WEAPONS = 1000;

    private const PREVIEW_LIMIT = 50;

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

    public function preview(Request $request): JsonResponse
    {
        [$weapons, $includeDate, $reviewDate] = $this->resolveExport($request);

        $preview = $weapons->take(self::PREVIEW_LIMIT)->values();

        return response()->json([
            'count' => $weapons->count(),
            'truncated' => $weapons->count() > self::PREVIEW_LIMIT,
            'include_date' => $includeDate,
            'review_date' => $reviewDate?->toDateString(),
            'headers' => MonthlyWeaponReviewRowMapper::headers(),
            'rows' => $preview
                ->values()
                ->map(fn (Weapon $weapon, int $index) => $this->rowMapper->map(
                    $weapon,
                    $index + 1,
                    $reviewDate,
                    $includeDate,
                ))
                ->all(),
        ]);
    }

    public function data(Request $request): StreamedResponse|RedirectResponse
    {
        [$weapons, $includeDate, $reviewDate] = $this->resolveExport($request);

        if ($weapons->isEmpty()) {
            return redirect()
                ->route('revista-armas.index')
                ->with('status', __('No hay armas para generar el Excel con los filtros actuales.'));
        }

        return $this->exporter->stream(
            MonthlyWeaponReviewSpreadsheetExporter::downloadFilename(),
            $this->exporter->pagesFromWeapons($weapons, $this->rowMapper, $reviewDate, $includeDate),
            $reviewDate,
            $includeDate,
        );
    }

    /**
     * @return array{0: Collection<int, Weapon>, 1: bool, 2: ?Carbon}
     */
    private function resolveExport(Request $request): array
    {
        $request->validate([
            'weapon_ids' => ['nullable', 'array'],
            'weapon_ids.*' => ['integer', 'min:1'],
            'include_date' => ['nullable', 'boolean'],
            'review_date' => ['nullable', 'date'],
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

        $includeDate = $request->has('include_date') ? $request->boolean('include_date') : true;
        $reviewDate = $includeDate
            ? Carbon::parse((string) $request->input('review_date', now()->toDateString()))->startOfDay()
            : null;

        return [
            $this->queryService->weaponsByIds($staff, $allowed),
            $includeDate,
            $reviewDate,
        ];
    }
}
