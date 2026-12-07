<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponPhotoStaging;
use App\Services\FieldRevistaAssignmentService;
use App\Services\Revista\RevistaAccessNotifier;
use App\Services\Revista\RevistaAcceptanceService;
use App\Services\Revista\RevistaWeaponListQuery;
use App\Services\RevistaArmasScopeService;
use App\Models\RevistaReport;
use Illuminate\Http\RedirectResponse;
use App\Support\RevistaWeaponPhotoSlots;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class RevistaArmasController extends Controller
{
    private const INDEX_PER_PAGE = 50;

    private const ASSIGN_SEARCH_LIMIT = 60;

    public function __construct(
        private readonly RevistaArmasScopeService $scopeService,
        private readonly FieldRevistaAssignmentService $assignmentService,
        private readonly RevistaWeaponListQuery $listQuery,
        private readonly RevistaAcceptanceService $acceptance,
        private readonly RevistaAccessNotifier $accessNotifier,
    ) {
        $this->middleware(['auth', 'revista.staff']);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->accessNotifier->sweepOncePerDay();
        $filters = $this->listQuery->filtersFrom($request);

        $weapons = $this->listQuery
            ->build($user, $filters, [
                'activeClientAssignment.client',
                'activePostAssignment.post',
                'activeWorkerAssignment.worker',
                'photos',
                'fieldUsers:id,name,email',
            ])
            ->paginate(self::INDEX_PER_PAGE)
            ->withQueryString();

        $weaponIds = $weapons->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $stagingByWeapon = $this->stagingProgress($weaponIds);

        $rows = $weapons->getCollection()->map(function (Weapon $weapon) use ($stagingByWeapon) {
            $official = $weapon->photos
                ->whereIn('description', RevistaWeaponPhotoSlots::keys())
                ->pluck('description')
                ->unique()
                ->count();
            $staging = $stagingByWeapon[$weapon->id] ?? null;

            return [
                'weapon' => $weapon,
                'official' => $official,
                'staging' => $staging,
                'status' => $staging !== null
                    ? RevistaWeaponListQuery::STATUS_REVIEW
                    : ($official >= RevistaWeaponPhotoSlots::requiredCount() ? RevistaWeaponListQuery::STATUS_DONE : RevistaWeaponListQuery::STATUS_PENDING),
                'imprint' => $weapon->imprintIsCurrent(),
            ];
        });

        return view('revista-armas.index', [
            'weapons' => $weapons,
            'rows' => $rows,
            'filters' => $filters,
            'summary' => $this->listQuery->summary($user),
            'fieldUsers' => $this->scopeService->fieldUsersQueryForStaff($user)->get(),
            'assignmentNotice' => session('revista_assignment_notice'),
            'acceptedReports' => $this->flashedReports($user),
        ]);
    }

    public function accept(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'weapon_ids' => ['required', 'array', 'min:1'],
            'weapon_ids.*' => ['integer', 'min:1'],
        ]);

        $weaponIds = array_map('intval', $data['weapon_ids']);
        $decision = $this->acceptance->resolveDecision($request->user(), $weaponIds, $request->input('report_decision'));

        if ($decision['blocked']) {
            return back()->with('revista_warning', __('No tiene permiso para reemplazar alguno de los informes existentes. Cree un informe nuevo o pida a un administrador.'));
        }

        if ($decision['needs_decision']) {
            return back()->with('revista_conflict', [
                'action' => route('revista-armas.accept'),
                'weapon_ids' => $weaponIds,
                'filters' => $request->only(['q', 'estado', 'usuario', 'impronta']),
                'reports' => $decision['conflicts'],
            ]);
        }

        $result = $this->acceptance->acceptMany($request->user(), $weaponIds, $decision['replace']);

        if ($result['accepted'] === 0) {
            return back()->with('revista_warning', __('Ninguna de las armas seleccionadas tiene las cinco fotos completas para aceptar.'));
        }

        $redirect = back()->with('status', trans_choice(
            '{1} 1 arma aceptada. Se generó el informe.|[2,*] :count armas aceptadas. Se generó el informe.',
            $result['accepted'],
            ['count' => $result['accepted']]
        ))->with('revista_reports', $result['reports']->pluck('id')->all());

        if ($result['skipped'] > 0) {
            $redirect->with('revista_warning', trans_choice(
                '{1} 1 arma se omitió por no tener las cinco fotos completas.|[2,*] :count armas se omitieron por no tener las cinco fotos completas.',
                $result['skipped'],
                ['count' => $result['skipped']]
            ));
        }

        return $redirect;
    }

    /**
     * @param  list<int>  $weaponIds
     * @return array<int, array{count: int, complete: bool, users: list<string>}>
     */
    private function stagingProgress(array $weaponIds): array
    {
        if ($weaponIds === []) {
            return [];
        }

        $rows = WeaponPhotoStaging::query()
            ->with('fieldUser:id,name')
            ->whereIn('weapon_id', $weaponIds)
            ->whereIn('description', RevistaWeaponPhotoSlots::keys())
            ->get()
            ->groupBy('weapon_id');

        return $rows->map(function (Collection $items) {
            $byUser = $items->groupBy('user_id');
            $best = $byUser->map(fn (Collection $userRows) => $userRows->pluck('description')->unique()->count())->max();

            return [
                'count' => (int) $best,
                'complete' => (int) $best >= RevistaWeaponPhotoSlots::requiredCount(),
                'users' => $byUser->map(fn (Collection $userRows) => $userRows->first()?->fieldUser?->name ?? '—')->values()->all(),
            ];
        })->all();
    }

    /**
     * @return Collection<int, RevistaReport>
     */
    private function flashedReports(User $user): Collection
    {
        $ids = (array) session('revista_reports', []);
        if ($ids === []) {
            return collect();
        }

        return RevistaReport::query()
            ->with(['pdfFile', 'docxFile'])
            ->whereIn('id', $ids)
            ->where('generated_by', $user->id)
            ->get();
    }
    public function searchAssignableWeapons(Request $request): JsonResponse
    {
        $term = trim($request->string('q')->toString());
        $limit = min(100, max(1, $request->integer('limit') ?: self::ASSIGN_SEARCH_LIMIT));

        $query = $this->scopeService->weaponsQueryForStaff($request->user(), [
            'activeClientAssignment.client',
            'activePostAssignment.post',
            'activeWorkerAssignment.worker',
        ]);

        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function ($inner) use ($like) {
                $inner
                    ->where('serial_number', 'like', $like)
                    ->orWhere('internal_code', 'like', $like)
                    ->orWhere('brand', 'like', $like)
                    ->orWhere('caliber', 'like', $like)
                    ->orWhere('weapon_type', 'like', $like)
                    ->orWhereHas('activeClientAssignment.client', function ($clientQuery) use ($like) {
                        $clientQuery->where('name', 'like', $like);
                    })
                    ->orWhereHas('activePostAssignment.post', function ($postQuery) use ($like) {
                        $postQuery->where('name', 'like', $like);
                    })
                    ->orWhereHas('activeWorkerAssignment.worker', function ($workerQuery) use ($like) {
                        $workerQuery->where('name', 'like', $like);
                    });
            });
        }

        /** @var Collection<int, Weapon> $weapons */
        $weapons = $query->limit($limit)->get();

        return response()->json([
            'items' => $weapons->map(function (Weapon $weapon) {
                $clientName = $weapon->activeClientAssignment?->client?->name;

                $assignment = [];
                if ($weapon->activePostAssignment?->post) {
                    $assignment[] = __('Puesto').': '.$weapon->activePostAssignment->post->name;
                }
                if ($weapon->activeWorkerAssignment?->worker) {
                    $assignment[] = __('Trabajador').': '.$weapon->activeWorkerAssignment->worker->name;
                }

                return [
                    'id' => $weapon->id,
                    'serial_number' => $weapon->serial_number,
                    'weapon_type' => $weapon->weapon_type,
                    'brand' => $weapon->brand,
                    'client_name' => $clientName ?: '—',
                    'assignment' => $assignment,
                ];
            })->values()->all(),
        ]);
    }

    public function assign(Request $request)
    {
        $data = $request->validate([
            'field_user_id' => ['required', 'integer', 'exists:users,id'],
            'weapon_ids' => ['required', 'array', 'min:1'],
            'weapon_ids.*' => ['integer'],
        ]);

        $fieldUser = User::query()->findOrFail($data['field_user_id']);
        $result = $this->assignmentService->assign($request->user(), $fieldUser, $data['weapon_ids']);

        $redirect = back()->with('status', __('Armas enviadas a campo.'));

        if ($result['notice']) {
            $redirect->with('revista_assignment_notice', [
                'field_name' => $result['field_name'],
                'owner_name' => $result['owner_name'],
            ]);
        }

        return $redirect;
    }

    public function photos(Request $request, Weapon $weapon): JsonResponse
    {
        if (! $this->scopeService->canStaffManageWeapon($request->user(), $weapon)) {
            abort(403);
        }

        $weapon->load('photos.file');
        $official = $weapon->photos->keyBy('description');

        $staging = WeaponPhotoStaging::query()
            ->with(['file', 'fieldUser:id,name'])
            ->where('weapon_id', $weapon->id)
            ->whereIn('description', RevistaWeaponPhotoSlots::keys())
            ->get()
            ->groupBy('user_id');

        return response()->json([
            'weapon' => [
                'id' => $weapon->id,
                'serial_number' => $weapon->serial_number,
            ],
            'slots' => collect(RevistaWeaponPhotoSlots::descriptions())->map(function (string $label, string $description) use ($official, $weapon) {
                $photo = $official->get($description);

                return [
                    'description' => $description,
                    'label' => $label,
                    'url' => $photo?->file ? route('revista-armas.photos.official', [$weapon, $photo]).'?v='.($photo->file->updated_at?->timestamp ?? 0) : null,
                ];
            })->values(),
            'reviews' => $staging->map(function ($rows, $userId) use ($weapon) {
                $fieldUser = $rows->first()?->fieldUser;
                $byDescription = $rows->keyBy('description');

                return [
                    'field_user_id' => (int) $userId,
                    'name' => $fieldUser?->name ?? '—',
                    'complete' => $rows->pluck('description')->unique()->count() >= RevistaWeaponPhotoSlots::requiredCount(),
                    'slots' => collect(RevistaWeaponPhotoSlots::descriptions())->map(function (string $label, string $description) use ($byDescription, $weapon) {
                        $row = $byDescription->get($description);

                        return [
                            'description' => $description,
                            'label' => $label,
                            'url' => $row?->file ? route('revista-armas.photos.staging', [$weapon, $row]).'?v='.($row->file->updated_at?->timestamp ?? 0) : null,
                        ];
                    })->values(),
                ];
            })->values(),
            'upload_url' => route('weapons.photos.store', $weapon),
        ]);
    }
}
