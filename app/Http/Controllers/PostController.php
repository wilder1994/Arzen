<?php

namespace App\Http\Controllers;

use App\Events\AssignmentChanged;
use App\Events\PostChanged;
use App\Events\WorkerChanged;
use App\Models\Client;
use App\Models\AuditLog;
use App\Models\Installation;
use App\Models\Post;
use App\Models\PostHistory;
use App\Models\Weapon;
use App\Models\WeaponPostAssignment;
use App\Models\Worker;
use App\Models\WorkerHistory;
use App\Services\ArmerilloArchiveGuard;
use App\Support\Installations\InstallationAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    public function __construct(
        private readonly ArmerilloArchiveGuard $armerilloArchiveGuard,
    ) {
        $this->middleware(function ($request, $next) {
            $user = $request->user();
            $action = $request->route()?->getActionMethod();

            if ($action === 'index' || $action === 'histories') {
                if (!$user?->isAdmin() && !$user?->isResponsible() && !$user?->isAuditor()) {
                    abort(403);
                }

                return $next($request);
            }

            $writes = ['create', 'store', 'edit', 'update', 'destroy', 'restore'];
            if (in_array($action, $writes, true)) {
                if ($user?->isAdmin()) {
                    return $next($request);
                }
                if ($user?->isResponsibleLevelOne()) {
                    return $next($request);
                }

                abort(403);
            }

            abort(403);
        });
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $search = trim((string) $request->input('q', ''));
        $clientId = $request->integer('client_id');
        $archiveFilter = $request->input('archive', 'active');
        if (!in_array($archiveFilter, ['active', 'archived', 'all'], true)) {
            $archiveFilter = 'active';
        }

        $scopedQuery = Post::query();
        if ($user?->isResponsible() && !$user?->isAdmin()) {
            $scopedQuery->whereIn('client_id', $user->clients()->pluck('clients.id'));
        }

        $postsGlobalTotal = (clone $scopedQuery)->count();
        $query = (clone $scopedQuery)->with(['client', 'installation']);

        if ($archiveFilter === 'archived') {
            $query->archived();
        } elseif ($archiveFilter === 'active') {
            $query->active();
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', '%' . $search . '%')
                    ->orWhere('address', 'like', '%' . $search . '%');
            });
        }

        if ($clientId) {
            $query->where('client_id', $clientId);
        }

        $posts = $query->orderBy('name')
            ->paginate(15)
            ->appends($request->except(['_rt']));

        if ($request->ajax()) {
            return response()->json([
                'tbody' => view('posts.partials.index_rows', compact('posts'))->render(),
                'pagination' => view('posts.partials.index_pagination', compact('posts'))->render(),
                'total_global' => $postsGlobalTotal,
            ])
                ->withHeaders([
                    'Cache-Control' => 'private, no-store, must-revalidate',
                    'Vary' => 'Cookie',
                ]);
        }

        if ($user?->isResponsible() && !$user?->isAdmin()) {
            $clients = $user->clients()->orderBy('name')->get();
        } else {
            $clients = Client::orderBy('name')->get();
        }

        return response()
            ->view('posts.index', compact('posts', 'clients', 'search', 'clientId', 'archiveFilter', 'postsGlobalTotal'))
            ->withHeaders([
                'Cache-Control' => 'private, no-store, must-revalidate',
                'Vary' => 'Cookie',
            ]);
    }

    /**
     * @return list<int>|null null = todos los clientes
     */
    private function allowedClientIds(Request $request): ?array
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            return null;
        }

        if ($user?->isResponsibleLevelOne()) {
            return $user->clients()->pluck('clients.id')->map(fn ($id) => (int) $id)->all();
        }

        return [];
    }

    private function installationValidationRules(Request $request): array
    {
        $allowed = $this->allowedClientIds($request);

        return [
            'required',
            Rule::exists('installations', 'id')->where(function ($query) use ($allowed) {
                $query->whereNull('archived_at');

                if ($allowed !== null) {
                    $query->whereIn('client_id', $allowed);
                }
            }),
        ];
    }

    private function installationsForForm(Request $request)
    {
        $allowed = $this->allowedClientIds($request);

        return Installation::query()
            ->active()
            ->with('client:id,name,is_own_company')
            ->when($allowed !== null, fn ($query) => $query->whereIn('client_id', $allowed))
            ->orderByDesc('is_client_site')
            ->orderBy('name')
            ->get()
            ->sortBy(fn (Installation $installation) => [$installation->client?->is_own_company ? 0 : 1, $installation->client?->name])
            ->groupBy(fn (Installation $installation) => $installation->client?->name ?? '');
    }

    private function postNameRule(Request $request, ?Post $ignore = null)
    {
        $rule = Rule::unique('posts', 'name')->where(
            fn ($q) => $q->where('installation_id', (int) $request->input('installation_id'))->whereNull('archived_at')
        );

        return $ignore ? $rule->ignore($ignore->id) : $rule;
    }

    public function create(Request $request)
    {
        $this->authorize('create', Post::class);

        $installationsByClient = $this->installationsForForm($request);
        $selectedInstallationId = $request->integer('installation_id') ?: null;

        return view('posts.create', compact('installationsByClient', 'selectedInstallationId'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Post::class);

        $data = $request->validate([
            'installation_id' => $this->installationValidationRules($request),
            'name' => ['required', 'string', 'max:255', $this->postNameRule($request)],
            'notes' => ['nullable', 'string'],
        ]);

        $data['archived_at'] = null;

        $post = Post::create($data);

        PostHistory::create([
            'post_id' => $post->id,
            'user_id' => $request->user()?->id,
            'body' => $this->initialHistoryBody($request->user()?->name, $data['notes'] ?? null),
        ]);

        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'post_created',
            'auditable_type' => Post::class,
            'auditable_id' => $post->id,
            'before' => null,
            'after' => $post->only(['client_id', 'name', 'address', 'city', 'department']),
        ]);

        event(new PostChanged('created', $post->id, ['client_id' => $post->client_id]));

        return redirect()
            ->route('installations.edit', $post->installation_id)
            ->with('status', __('Puesto creado.'));
    }

    public function histories(Request $request, Post $post)
    {
        $this->authorize('view', $post);

        $entries = $post->histories()
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PostHistory $h) => [
                'id' => $h->id,
                'body' => $h->body,
                'user' => $h->user?->name,
                'at' => $h->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            ]);

        return response()->json(['entries' => $entries]);
    }

    public function edit(Request $request, Post $post)
    {
        $this->authorize('update', $post);

        $installationsByClient = $this->installationsForForm($request);
        $selectedInstallationId = $post->installation_id;

        return view('posts.edit', compact('post', 'installationsByClient', 'selectedInstallationId'));
    }

    public function update(Request $request, Post $post)
    {
        $this->authorize('update', $post);

        $data = $request->validate([
            'installation_id' => $this->installationValidationRules($request),
            'name' => ['required', 'string', 'max:255', $this->postNameRule($request, $post)],
            'notes' => ['nullable', 'string'],
            'change_note' => ['required', 'string', 'min:3', 'max:5000'],
        ]);

        $changeNote = trim((string) ($data['change_note'] ?? ''));
        unset($data['change_note']);

        $before = $post->only(['client_id', 'installation_id', 'name', 'address', 'city', 'department', 'notes']);

        $post->update($data);

        PostHistory::create([
            'post_id' => $post->id,
            'user_id' => $request->user()?->id,
            'body' => $changeNote,
        ]);

        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'post_updated',
            'auditable_type' => Post::class,
            'auditable_id' => $post->id,
            'before' => $before,
            'after' => $post->only(['client_id', 'name', 'address', 'city', 'department', 'notes']),
        ]);

        event(new PostChanged('updated', $post->id, ['client_id' => $post->client_id]));

        return redirect()->route('posts.index')->with('status', 'Puesto actualizado.');
    }

    public function destroy(Request $request, Post $post)
    {
        $this->authorize('delete', $post);

        $inventory = $this->armerilloArchiveGuard->inventory($post, $request->user());
        if ($inventory['has_material']) {
            $data = $request->validate([
                'destination_post_id' => ['required', 'integer', 'exists:posts,id'],
                'return' => ['nullable', 'string', 'max:40'],
            ]);

            try {
                $destination = Post::query()->findOrFail((int) $data['destination_post_id']);
                $this->armerilloArchiveGuard->relocate($post, $destination, $request->user());
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $target = $request->input('return') === 'installation' && $post->installation_id
                    ? route('installations.edit', $post->installation_id).'#armerillo-'.$post->id
                    : route('posts.index');

                return redirect()
                    ->to($target)
                    ->withErrors($exception->errors())
                    ->with('armerillo_archive_alarm', $inventory)
                    ->withInput();
            }
        }

        $before = $post->only(['client_id', 'name']);

        $weaponIdsAffected = [];
        $releasedWorkers = [];

        DB::transaction(function () use ($post, $request, &$weaponIdsAffected, &$releasedWorkers) {
            $weaponIdsAffected = WeaponPostAssignment::query()
                ->where('post_id', $post->id)
                ->where('is_active', true)
                ->pluck('weapon_id')
                ->all();

            WeaponPostAssignment::query()
                ->where('post_id', $post->id)
                ->where('is_active', true)
                ->update([
                    'end_at' => now()->toDateString(),
                    'is_active' => null,
                ]);

            foreach (Worker::query()->where('post_id', $post->id)->get() as $worker) {
                $workerBefore = $worker->only(['client_id', 'post_id']);
                $worker->update(['post_id' => null]);
                $releasedWorkers[] = $worker;

                WorkerHistory::query()->create([
                    'worker_id' => $worker->id,
                    'user_id' => $request->user()?->id,
                    'body' => __('Puesto: :from → :to', ['from' => $post->name, 'to' => __('sin puesto')]),
                ]);

                AuditLog::create([
                    'user_id' => $request->user()?->id,
                    'action' => 'worker_updated',
                    'auditable_type' => Worker::class,
                    'auditable_id' => $worker->id,
                    'before' => $workerBefore,
                    'after' => $worker->only(['client_id', 'post_id']),
                ]);
            }

            $post->archived_at = now();
            $post->save();
        });

        foreach ($weaponIdsAffected as $weaponId) {
            $weapon = Weapon::query()->with('activeClientAssignment')->find($weaponId);
            $clientId = $weapon?->activeClientAssignment?->client_id;
            event(new AssignmentChanged('unassigned', $weaponId, [
                'client_id' => $clientId,
            ]));
        }

        foreach ($releasedWorkers as $worker) {
            event(new WorkerChanged('updated', $worker->id, ['client_id' => $worker->client_id]));
        }

        AuditLog::create([
            'user_id' => request()->user()?->id,
            'action' => 'post_archived',
            'auditable_type' => Post::class,
            'auditable_id' => $post->id,
            'before' => $before,
            'after' => ['archived_at' => $post->archived_at?->toDateTimeString()],
        ]);

        event(new PostChanged('archived', $post->id, ['client_id' => $post->client_id]));

        PostHistory::create([
            'post_id' => $post->id,
            'user_id' => request()->user()?->id,
            'body' => __('Registro: puesto archivado. Las personas y las armas quedaron sin puesto.'),
        ]);

        $archiveNote = $inventory['has_material']
            ? __('Armerillo archivado: :name. El material se reubicó antes del archivo.', ['name' => $post->name])
            : __('Puesto archivado: :name. Las personas y las armas quedaron sin puesto.', ['name' => $post->name]);

        $this->noteInstallationMovement($request, $post, $archiveNote);

        $target = $request->input('return') === 'installation' && $post->installation_id
            ? route('installations.edit', $post->installation_id).($post->custody_role === \App\Support\PostCustodyRole::ARMERILLO ? '#armerillo-'.$post->id : '#puesto-'.$post->id)
            : route('posts.index', ['archive' => 'archived']);

        return redirect()
            ->to($target)
            ->with('status', $inventory['has_material']
                ? __('Armerillo archivado. El material quedó en el armerillo de destino.')
                : __('Puesto archivado. Las personas y las armas quedaron sin puesto.'));
    }

    public function restore(Request $request, Post $post)
    {
        $this->authorize('restore', $post);

        $conflict = Post::query()
            ->where('installation_id', $post->installation_id)
            ->where('name', $post->name)
            ->active()
            ->where('id', '!=', $post->id)
            ->exists();

        if ($conflict) {
            $target = $request->input('return') === 'installation' && $post->installation_id
                ? route('installations.edit', $post->installation_id)
                : route('posts.index', ['archive' => 'archived']);

            return redirect()
                ->to($target)
                ->withErrors([
                    'restore' => 'Ya existe un puesto activo con el mismo nombre en esta instalación. Edite el nombre (puesto archivado o activo) antes de reactivar.',
                ]);
        }

        $wasArchivedAt = $post->archived_at;

        $post->archived_at = null;
        $post->save();

        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'post_restored',
            'auditable_type' => Post::class,
            'auditable_id' => $post->id,
            'before' => ['archived_at' => $wasArchivedAt?->toDateTimeString()],
            'after' => ['archived_at' => null],
        ]);

        event(new PostChanged('restored', $post->id, ['client_id' => $post->client_id]));

        PostHistory::create([
            'post_id' => $post->id,
            'user_id' => $request->user()?->id,
            'body' => __('Registro: puesto reactivado.'),
        ]);

        $this->noteInstallationMovement($request, $post, __('Puesto reactivado: :name.', ['name' => $post->name]));

        $target = $request->input('return') === 'installation' && $post->installation_id
            ? route('installations.edit', $post->installation_id).'#puesto-'.$post->id
            : route('posts.index');

        return redirect()->to($target)->with('status', __('Puesto reactivado.'));
    }

    private function noteInstallationMovement(Request $request, Post $post, string $detail): void
    {
        if (! $post->installation_id) {
            return;
        }

        $installation = Installation::query()->find($post->installation_id);
        if (! $installation) {
            return;
        }

        InstallationAudit::movement($request->user()?->id, $installation, $detail);
    }

    private function initialHistoryBody(?string $userName, ?string $notes): string
    {
        $header = __('Registro inicial.');
        if ($userName) {
            $header .= ' ' . __('Usuario: :name.', ['name' => $userName]);
        }
        $notes = $notes !== null ? trim($notes) : '';
        if ($notes !== '') {
            return $header . "\n\n" . __('Notas:') . "\n" . $notes;
        }

        return $header;
    }
}
