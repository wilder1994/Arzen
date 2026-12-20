<?php

namespace App\Http\Controllers;

use App\Models\Weapon;
use App\Services\Formats\MonthlyWeaponReviewQueryService;
use App\Services\Imports\ImportTemplateExporter;
use App\Services\Formats\MonthlyWeaponReviewRowMapper;
use App\Services\Formats\MonthlyWeaponReviewSpreadsheetExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FormatController extends Controller
{
    public function __construct(
        private readonly MonthlyWeaponReviewQueryService $queryService,
        private readonly MonthlyWeaponReviewRowMapper $rowMapper,
        private readonly MonthlyWeaponReviewSpreadsheetExporter $spreadsheetExporter,
    ) {
        $this->middleware(function (Request $request, $next) {
            $this->authorize('viewAny', Weapon::class);

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        return view('formats.index', [
            'formOptions' => $this->queryService->formOptions(),
            'columnKeys' => $this->queryService->columnKeys(),
            'tableColumnKeys' => $this->queryService->tableColumnKeys(),
            'tableHeaders' => MonthlyWeaponReviewRowMapper::headers(),
        ]);
    }

    public function downloadWeaponTemplate(ImportTemplateExporter $templateExporter): StreamedResponse
    {
        return $templateExporter->streamWeaponTemplate();
    }

    public function downloadClientTemplate(ImportTemplateExporter $templateExporter): StreamedResponse
    {
        return $templateExporter->streamClientTemplate();
    }

    public function downloadWorkerTemplate(ImportTemplateExporter $templateExporter): StreamedResponse
    {
        return $templateExporter->streamWorkerTemplate();
    }

    public function downloadEmptyMonthlyReview(): StreamedResponse
    {
        return $this->spreadsheetExporter->stream(
            MonthlyWeaponReviewSpreadsheetExporter::downloadFilename(),
        );
    }

    public function monthlyReviewWeapons(Request $request): JsonResponse
    {
        $globalFilters = $this->queryService->globalFiltersFromRequest($request);
        $columnFilters = $this->queryService->columnFiltersFromRequest($request);
        [$includeDate, $reviewDate] = $this->queryService->dateOptionsFromRequest($request);
        $page = max(1, $request->integer('page', 1));

        $paginator = $this->queryService->paginatedTableRows(
            $request->user(),
            $globalFilters,
            $columnFilters,
            $page,
            $reviewDate,
            $includeDate,
        );

        $rowOffset = ($paginator->currentPage() - 1) * $paginator->perPage();

        return response()->json([
            'rows' => collect($paginator->items())
                ->values()
                ->map(fn (Weapon $weapon, int $index) => $this->queryService->tableRow(
                    $weapon,
                    $rowOffset + $index + 1,
                    $reviewDate,
                    $includeDate,
                ))
                ->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function monthlyReviewColumnOptions(Request $request): JsonResponse
    {
        $target = trim((string) $request->input('target', ''));
        abort_unless(in_array($target, $this->queryService->columnKeys(), true), 422);

        [$includeDate, $reviewDate] = $this->queryService->dateOptionsFromRequest($request);

        $values = $this->queryService->columnFilterOptions(
            $request->user(),
            $this->queryService->globalFiltersFromRequest($request),
            $this->queryService->columnFiltersFromRequest($request),
            $target,
            $reviewDate,
            $includeDate,
        );

        return response()->json(['values' => $values]);
    }

    public function previewMonthlyReview(Request $request): JsonResponse
    {
        $weaponIds = $this->validatedWeaponIds($request);
        [$includeDate, $reviewDate] = $this->queryService->dateOptionsFromRequest($request);
        $weapons = $this->queryService->weaponsByIds($request->user(), $weaponIds);
        $count = $weapons->count();

        return response()->json([
            'count' => $count,
            'pages' => $this->queryService->pageCount($count),
            'rows_per_page' => MonthlyWeaponReviewQueryService::ROWS_PER_PAGE,
            'include_date' => $includeDate,
            'review_date' => $reviewDate?->toDateString(),
            'headers' => MonthlyWeaponReviewRowMapper::headers(),
            'rows' => $weapons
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

    public function downloadMonthlyReview(Request $request): StreamedResponse|\Illuminate\Http\RedirectResponse
    {
        $weaponIds = $this->validatedWeaponIds($request);
        [$includeDate, $reviewDate] = $this->queryService->dateOptionsFromRequest($request);

        if ($weaponIds === []) {
            return redirect()
                ->route('formatos.index')
                ->with('status', __('Seleccione al menos un arma para generar el Excel.'));
        }

        $weapons = $this->queryService->weaponsByIds($request->user(), $weaponIds);

        if ($weapons->isEmpty()) {
            return redirect()
                ->route('formatos.index')
                ->with('status', __('No se encontraron armas válidas en su selección.'));
        }

        if ($weapons->count() !== count($weaponIds)) {
            return redirect()
                ->route('formatos.index')
                ->with('status', __('Parte de la selección ya no está disponible. Actualice la tabla e intente de nuevo.'));
        }

        $pages = $this->spreadsheetExporter->pagesFromWeapons($weapons, $this->rowMapper, $reviewDate, $includeDate);

        return $this->spreadsheetExporter->stream(
            MonthlyWeaponReviewSpreadsheetExporter::downloadFilename(),
            $pages,
            $reviewDate,
            $includeDate,
        );
    }

    /**
     * @return list<int>
     */
    private function validatedWeaponIds(Request $request): array
    {
        $request->validate([
            'weapon_ids' => ['required', 'array', 'min:1'],
            'weapon_ids.*' => ['integer', 'min:1'],
            'include_date' => ['nullable', 'boolean'],
            'review_date' => ['nullable', 'date'],
        ]);

        return collect($request->input('weapon_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }
}
