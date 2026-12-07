<?php

namespace App\Http\Controllers;

use App\Models\IncidentType;
use App\Models\WeaponIncident;
use App\Services\WeaponIncidentReportService;
use Illuminate\Http\Request;

class WeaponIncidentReportController extends Controller
{
    public function __construct(private readonly WeaponIncidentReportService $reports)
    {
        $this->middleware(function ($request, $next) {
            $this->authorize('viewAny', WeaponIncident::class);

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        return $this->renderPage($request);
    }

    public function show(Request $request, IncidentType $incidentType)
    {
        if (! $incidentType->is_reportable) {
            abort(404);
        }

        return $this->renderPage($request, $incidentType);
    }

    public function case(Request $request, WeaponIncident $weaponIncident)
    {
        $this->authorize('view', $weaponIncident);

        $incident = $this->reports->findIncidentForUser($request->user(), $weaponIncident);
        $statusOptions = WeaponIncident::statusOptions();
        $returnPath = $request->headers->get('referer')
            ? (parse_url((string) $request->headers->get('referer'), PHP_URL_PATH) ?: route('reports.weapon-incidents.index', [], false))
            : route('reports.weapon-incidents.index', [], false);

        if (! str_starts_with((string) $returnPath, '/reports/weapon-incidents')) {
            $returnPath = route('reports.weapon-incidents.index', [], false);
        }

        return view('reports.weapon-incidents.partials.case-panel', [
            'incident' => $incident,
            'statusOptions' => $statusOptions,
            'returnPath' => $returnPath,
        ]);
    }

    public function searchWeapons(Request $request)
    {
        $results = $this->reports->searchWeapons(
            $request->user(),
            $request->string('q')->toString(),
            (int) $request->input('limit', 8)
        );

        return response()->json([
            'items' => $results->values()->all(),
        ]);
    }

    private function renderPage(Request $request, ?IncidentType $selectedType = null)
    {
        $filters = $this->reports->filtersFromRequest($request->all());
        $dashboard = $this->reports->dashboard($request->user(), $filters, $selectedType);
        $incidents = $this->reports->incidentsForReportTable($request->user(), $filters, $selectedType);
        $types = IncidentType::query()
            ->with(['modalities' => fn ($query) => $query->where('is_active', true)])
            ->where('is_active', true)
            ->reportable()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $modalityMap = $types->mapWithKeys(fn (IncidentType $type) => [
            $type->id => $type->modalities->map(fn ($modality) => [
                'id' => $modality->id,
                'name' => $modality->name,
            ])->values()->all(),
        ])->all();

        $selectedWeapon = old('weapon_id')
            ? $this->reports->findSearchWeapon($request->user(), (int) old('weapon_id'))
            : null;
        $years = $this->reports->availableYears($request->user(), $selectedType);
        $clients = $this->reports->availableClients($request->user());
        $statusOptions = WeaponIncident::statusOptions();
        $canCreate = $request->user()->can('create', WeaponIncident::class);
        $returnPath = $request->getRequestUri();

        $caseUrlTemplate = str_replace(
            '0',
            '__INCIDENT__',
            route('reports.weapon-incidents.case', ['weaponIncident' => 0])
        );

        $incidentConfig = [
            'modalityMap' => $modalityMap,
            'searchUrl' => route('reports.weapon-incidents.weapons.search'),
            'caseUrlTemplate' => $caseUrlTemplate,
            'casePlaceholder' => '__INCIDENT__',
            'openCreate' => (bool) (old('incident_type_id') && ! old('focus_incident_id')),
            'openCaseId' => old('focus_incident_id', $request->input('focus_incident'))
                ? (int) old('focus_incident_id', $request->input('focus_incident'))
                : null,
            'types' => $types->map(fn (IncidentType $type) => [
                'id' => $type->id,
                'name' => $type->name,
                'requires_modality' => (bool) $type->requires_modality,
                'requires_attachment' => (bool) $type->requires_attachment,
            ])->values()->all(),
        ];

        return view('reports.weapon-incidents.index', compact(
            'dashboard',
            'incidents',
            'types',
            'modalityMap',
            'years',
            'clients',
            'selectedWeapon',
            'filters',
            'selectedType',
            'statusOptions',
            'canCreate',
            'returnPath',
            'incidentConfig',
        ));
    }
}
