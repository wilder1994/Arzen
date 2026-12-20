<?php

namespace App\Http\Controllers;

use App\Events\AssignmentChanged;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Post;
use App\Models\Weapon;
use App\Models\WeaponAmmunitionLine;
use App\Models\WeaponPostAssignment;
use App\Models\WeaponProviderLine;
use App\Models\WeaponWorkerAssignment;
use App\Models\Worker;
use App\Services\AmmunitionStockService;
use App\Services\ProviderStockService;
use App\Services\WeaponCustodyService;
use App\Services\WeaponHistoryService;
use App\Services\WeaponMaterialService;
use App\Support\MapCoordinates;
use App\Support\PostCustodyRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WeaponInternalAssignmentController extends Controller
{
    public function __construct(
        private readonly WeaponHistoryService $weaponHistory,
        private readonly AmmunitionStockService $ammunition,
        private readonly ProviderStockService $providers,
        private readonly WeaponMaterialService $material,
        private readonly WeaponCustodyService $custody,
    ) {}

    public function store(Request $request, Weapon $weapon)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }

        $data = $request->validate([
            'post_id' => [
                'nullable',
                Rule::exists('posts', 'id')->where(fn ($q) => $q->whereNull('archived_at')),
            ],
            'worker_id' => [
                'nullable',
                Rule::exists('workers', 'id')->where(fn ($q) => $q->whereNull('archived_at')),
            ],
            'start_at' => ['nullable', 'date'],
            'reason' => ['nullable', 'string'],
            'lines' => ['nullable', 'array'],
            'lines.*.stock_id' => ['required', 'integer', 'exists:ammunition_stocks,id'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
            'provider_lines' => ['nullable', 'array'],
            'provider_lines.*.stock_id' => ['required', 'integer', 'exists:provider_stocks,id'],
            'provider_lines.*.quantity' => ['required', 'integer', 'min:1'],
            'provider_count' => ['nullable', 'integer', 'min:0'],
        ]);

        $postId = $data['post_id'] ?? null;
        $workerId = $data['worker_id'] ?? null;
        $replace = $request->boolean('replace');

        if (! $postId && ! $workerId) {
            $message = __('weapons.internal_assignment_requires_post_or_worker');

            return back()
                ->withErrors([
                    'post_id' => $message,
                    'worker_id' => $message,
                    'assignment' => $message,
                ])
                ->withInput();
        }

        $activeClientAssignment = $weapon->activeClientAssignment()->first();
        if (! $activeClientAssignment) {
            abort(422, 'El arma no tiene destino operativo activo.');
        }

        if ($msg = $weapon->forMaintenanceBlockMessage()) {
            return back()->withErrors(['assignment' => $msg])->withInput();
        }

        if ($msg = $weapon->pendingTransferBlockMessage($user)) {
            return back()->withErrors(['post_id' => $msg])->withInput();
        }

        $this->authorizeInternalAssignment($weapon, $user, $activeClientAssignment->responsible_user_id);

        $activePost = $weapon->activePostAssignment()->first();
        $activeWorker = $weapon->activeWorkerAssignment()->first();
        $isSamePost = $postId && $activePost && $activePost->post_id === (int) $postId;
        $isSameWorker = $workerId && $activeWorker && $activeWorker->worker_id === (int) $workerId;

        $unchanged = match (true) {
            $postId && $workerId => $isSamePost && $isSameWorker,
            (bool) $postId => $isSamePost && ! $activeWorker,
            (bool) $workerId => $isSameWorker && ! $activePost,
            default => false,
        };

        if (($activePost || $activeWorker) && !$replace && !$unchanged) {
            return back()
                ->withInput()
                ->with('replace_warning', true)
                ->with('replace_message', 'Ya existe una asignación interna activa. Confirma si deseas reemplazarla.');
        }

        $startAt = $data['start_at'] ?? now()->toDateString();
        $reason = $data['reason'] ?? null;
        $ammoCount = null;
        $lines = $data['lines'] ?? [];
        $providerLines = $data['provider_lines'] ?? [];
        $providerCount = null;

        if ($postId) {
            $post = Post::findOrFail($postId);
            if ($post->isArchived()) {
                abort(422, 'El puesto está archivado.');
            }
            $this->ensureClientMatches($user, $post->client_id, $activeClientAssignment->client_id, $post->name);
            if (! MapCoordinates::isFilled($post->latitude, $post->longitude)) {
                return back()
                    ->withInput()
                    ->with('internal_assignment_location_modal', [
                        'kind' => 'post',
                        'name' => $post->name,
                        'edit_url' => route('posts.edit', $post),
                    ]);
            }
        }

        if ($workerId) {
            $worker = Worker::findOrFail($workerId);
            if ($worker->isArchived()) {
                abort(422, 'El trabajador está archivado.');
            }
            $this->ensureClientMatches($user, $worker->client_id, $activeClientAssignment->client_id, $worker->name);
            if (! $user->isAdmin() && $worker->responsible_user_id !== $user->id) {
                abort(403, 'Solo puede asignar trabajadores a su cargo.');
            }
            if (! $postId) {
                $client = Client::query()->find($worker->client_id);
                if (! $client || ! MapCoordinates::isFilled($client->latitude, $client->longitude)) {
                    return back()
                        ->withInput()
                        ->with('internal_assignment_location_modal', [
                            'kind' => 'client',
                            'name' => $client?->name ?? __('Cliente'),
                            'edit_url' => $client ? route('clients.edit', $client) : route('clients.index'),
                        ]);
                }
            }
        }

        $hadActiveInternal = $weapon->activePostAssignment()->exists() || $weapon->activeWorkerAssignment()->exists();

        $historyPost = null;
        $historyWorker = null;

        DB::transaction(function () use ($weapon, $user, $postId, $workerId, $startAt, $reason, $lines, $providerLines, $activeClientAssignment, &$historyPost, &$historyWorker, &$ammoCount, &$providerCount) {
            $before = $this->currentInternalState($weapon);
            $this->closeActiveAssignments($weapon);

            $post = null;
            $postAssignment = null;
            if ($postId) {
                $post = Post::findOrFail($postId);
                $historyPost = $post;
                if ($post->isArchived()) {
                    abort(422, 'El puesto está archivado.');
                }
                $this->ensureClientMatches($user, $post->client_id, $activeClientAssignment->client_id, $post->name);

                $postAssignment = WeaponPostAssignment::create([
                    'weapon_id' => $weapon->id,
                    'post_id' => $post->id,
                    'assigned_by' => $user->id,
                    'start_at' => $startAt,
                    'is_active' => true,
                    'reason' => $reason,
                    'ammo_count' => null,
                    'provider_count' => null,
                ]);
            }

            $worker = null;
            $workerAssignment = null;
            if ($workerId) {
                $worker = Worker::findOrFail($workerId);
                $historyWorker = $worker;
                if ($worker->isArchived()) {
                    abort(422, 'El trabajador está archivado.');
                }
                $this->ensureClientMatches($user, $worker->client_id, $activeClientAssignment->client_id, $worker->name);

                if (!$user->isAdmin() && $worker->responsible_user_id !== $user->id) {
                    abort(403, 'Solo puede asignar trabajadores a su cargo.');
                }

                $workerAssignment = WeaponWorkerAssignment::create([
                    'weapon_id' => $weapon->id,
                    'worker_id' => $worker->id,
                    'assigned_by' => $user->id,
                    'start_at' => $startAt,
                    'is_active' => true,
                    'reason' => $reason,
                    'ammo_count' => null,
                    'provider_count' => null,
                ]);
            }

            $ammoCount = $this->ammunition->assignToWeapon($weapon, $lines, $user);
            $providerCount = $this->providers->assignToWeapon($weapon, $providerLines, $user);
            if ($providerCount < 1) {
                $providerCount = null;
            }

            if ($postId && $workerId) {
                $this->logInternalAssignment($user, $weapon, 'internal_assigned_worker_and_post', $before, [
                    'post_id' => $post->id,
                    'worker_id' => $worker->id,
                    'post_assignment_id' => $postAssignment->id,
                    'worker_assignment_id' => $workerAssignment->id,
                    'start_at' => $startAt,
                ]);
            } elseif ($postId) {
                $this->logInternalAssignment($user, $weapon, 'internal_assigned_post', $before, [
                    'post_id' => $post->id,
                    'assignment_id' => $postAssignment->id,
                    'start_at' => $startAt,
                ]);
            } else {
                $this->logInternalAssignment($user, $weapon, 'internal_assigned_worker', $before, [
                    'worker_id' => $worker->id,
                    'assignment_id' => $workerAssignment->id,
                    'start_at' => $startAt,
                ]);
            }
        });

        $this->weaponHistory->recordInternalAssignment(
            $weapon,
            $user,
            $historyPost,
            $historyWorker,
            $reason,
            $ammoCount,
            $providerCount,
            $hadActiveInternal,
        );

        app()->terminating(function () use ($weapon, $activeClientAssignment, $postId, $workerId): void {
            event(new AssignmentChanged('assigned', $weapon->id, [
                'client_id' => $activeClientAssignment->client_id,
                'post_id' => $postId,
                'worker_id' => $workerId,
            ]));
        });

        return redirect()->route('weapons.show', $weapon)->with('status', 'Asignación interna actualizada.');
    }

    public function retire(Request $request, Weapon $weapon)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }

        $activeClientAssignment = $weapon->activeClientAssignment()->first();
        if ($activeClientAssignment) {
            $this->authorizeInternalAssignment($weapon, $user, $activeClientAssignment->responsible_user_id);
        } elseif (!$user->isAdmin()) {
            abort(403);
        }

        if ($msg = $weapon->forMaintenanceBlockMessage()) {
            return back()->withErrors(['assignment' => $msg])->withInput();
        }

        if ($msg = $weapon->pendingTransferBlockMessage($user)) {
            return redirect()->route('weapons.show', $weapon)->withErrors(['post_id' => $msg]);
        }

        if (! $weapon->activePostAssignment()->exists() && ! $weapon->activeWorkerAssignment()->exists()) {
            return redirect()->route('weapons.show', $weapon)->with('status', 'El arma no tiene asignación interna activa.');
        }

        $hasMaterial = $this->material->hasActiveMaterial($weapon);
        $data = $request->validate([
            'material_disposition' => [$hasMaterial ? 'required' : 'nullable', Rule::in(['return', 'write_off'])],
            'destination_post_id' => [
                Rule::requiredIf(fn () => $hasMaterial && $request->input('material_disposition') === 'return'),
                'nullable',
                'integer',
                'exists:posts,id',
            ],
            'observation' => [
                Rule::requiredIf(fn () => $hasMaterial && $request->input('material_disposition') === 'write_off'),
                'nullable',
                'string',
                'max:500',
            ],
        ]);

        $destination = null;
        if ($hasMaterial && ($data['material_disposition'] ?? null) === 'return') {
            $destination = Post::query()->findOrFail((int) $data['destination_post_id']);
            abort_unless(
                $destination->custody_role === PostCustodyRole::ARMERILLO && $destination->archived_at === null,
                422,
                __('Seleccione un armerillo activo.'),
            );
            abort_unless($this->custody->isArmerilloVisibleTo($user, $destination), 403, __('No puede usar ese armerillo.'));
        }

        $before = $this->currentInternalState($weapon);

        DB::transaction(function () use ($weapon, $user, $hasMaterial, $data, $destination) {
            if ($hasMaterial) {
                $this->material->disposeAll(
                    $weapon,
                    (string) $data['material_disposition'],
                    $data['observation'] ?? null,
                    $user,
                    $destination,
                );
            }

            $this->closeActiveAssignments($weapon);
        });

        $this->logInternalAssignment($user, $weapon, 'internal_assignment_retired', $before, [
            'post_id' => null,
            'worker_id' => null,
            'material_disposition' => $data['material_disposition'] ?? null,
            'destination_post_id' => $destination?->id,
            'destination' => $destination?->name,
            'observation' => $data['observation'] ?? null,
        ]);

        $this->weaponHistory->recordInternalRetired($weapon, $user);

        app()->terminating(function () use ($weapon, $activeClientAssignment): void {
            event(new AssignmentChanged('unassigned', $weapon->id, [
                'client_id' => $activeClientAssignment?->client_id,
            ]));
        });

        return redirect()->route('weapons.show', $weapon)->with('status', 'Asignación interna retirada.');
    }

    public function addAmmo(Request $request, Weapon $weapon)
    {
        $user = $this->guardMaterialAction($request, $weapon);
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.stock_id' => ['required', 'integer', 'exists:ammunition_stocks,id'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $this->material->addAmmo($weapon, $data['lines'], $user);

        return redirect()->route('weapons.show', $weapon)->with('status', __('Munición agregada al arma.'));
    }

    public function returnMaterial(Request $request, Weapon $weapon)
    {
        $user = $this->guardMaterialAction($request, $weapon);
        $data = $request->validate([
            'ammo_lines' => ['nullable', 'array'],
            'ammo_lines.*.id' => ['required', 'integer', 'exists:weapon_ammunition_lines,id'],
            'ammo_lines.*.quantity' => ['required', 'integer', 'min:1'],
            'provider_lines' => ['nullable', 'array'],
            'provider_lines.*.id' => ['required', 'integer', 'exists:weapon_provider_lines,id'],
            'provider_lines.*.quantity' => ['required', 'integer', 'min:1'],
            'destination_post_id' => ['required', 'integer', 'exists:posts,id'],
        ]);

        $destination = $this->resolveArmerillo($user, (int) $data['destination_post_id']);
        $this->material->batchReturn(
            $weapon,
            $data['ammo_lines'] ?? [],
            $data['provider_lines'] ?? [],
            $destination,
            $user,
        );

        return redirect()->route('weapons.show', $weapon)->with('status', __('Material devuelto al armerillo.'));
    }

    public function writeOffMaterial(Request $request, Weapon $weapon)
    {
        $user = $this->guardMaterialAction($request, $weapon);
        $data = $request->validate([
            'ammo_lines' => ['nullable', 'array'],
            'ammo_lines.*.id' => ['required', 'integer', 'exists:weapon_ammunition_lines,id'],
            'ammo_lines.*.quantity' => ['required', 'integer', 'min:1'],
            'provider_lines' => ['nullable', 'array'],
            'provider_lines.*.id' => ['required', 'integer', 'exists:weapon_provider_lines,id'],
            'provider_lines.*.quantity' => ['required', 'integer', 'min:1'],
            'observation' => ['required', 'string', 'max:500'],
        ]);

        $this->material->batchWriteOff(
            $weapon,
            $data['ammo_lines'] ?? [],
            $data['provider_lines'] ?? [],
            $data['observation'],
            $user,
        );

        return redirect()->route('weapons.show', $weapon)->with('status', __('Material dado de baja.'));
    }

    public function swapMaterial(Request $request, Weapon $weapon)
    {
        $user = $this->guardMaterialAction($request, $weapon);
        $data = $request->validate([
            'ammo_lines' => ['required', 'array', 'min:1'],
            'ammo_lines.*.id' => ['required', 'integer', 'exists:weapon_ammunition_lines,id'],
            'ammo_lines.*.quantity' => ['required', 'integer', 'min:1'],
            'old_disposition' => ['required', Rule::in(['return', 'write_off'])],
            'old_destination_post_id' => [
                Rule::requiredIf(fn () => $request->input('old_disposition') === 'return'),
                'nullable',
                'integer',
                'exists:posts,id',
            ],
            'observation' => [
                Rule::requiredIf(fn () => $request->input('old_disposition') === 'write_off'),
                'nullable',
                'string',
                'max:500',
            ],
            'new_source' => ['required', Rule::in(['from_stock', 'receive'])],
            'lines' => ['nullable', 'array'],
            'lines.*.stock_id' => ['required', 'integer', 'exists:ammunition_stocks,id'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
            'receive' => ['nullable', 'array'],
            'receive.brand_id' => ['nullable', 'integer', 'exists:weapon_brands,id'],
            'receive.caliber_id' => ['nullable', 'integer', 'exists:weapon_calibers,id'],
            'receive.lot' => ['nullable', 'string', 'max:100'],
            'receive.quantity' => ['nullable', 'integer', 'min:1'],
            'receive.post_id' => ['nullable', 'integer', 'exists:posts,id'],
        ]);

        $oldDestination = null;
        if (($data['old_disposition'] ?? null) === 'return') {
            $oldDestination = $this->resolveArmerillo($user, (int) $data['old_destination_post_id']);
        }

        $receive = $data['receive'] ?? null;
        if (($data['new_source'] ?? null) === 'receive' && ! empty($receive['post_id'])) {
            $this->resolveArmerillo($user, (int) $receive['post_id']);
        }

        $this->material->batchSwapAmmo(
            $weapon,
            $data['ammo_lines'],
            (string) $data['old_disposition'],
            $oldDestination,
            (string) $data['new_source'],
            $data['lines'] ?? [],
            $receive,
            $data['observation'] ?? null,
            $user,
        );

        return redirect()->route('weapons.show', $weapon)->with('status', __('Lote de munición cambiado.'));
    }

    public function returnAmmo(Request $request, Weapon $weapon, WeaponAmmunitionLine $line)
    {
        $user = $this->guardMaterialAction($request, $weapon);
        $this->assertAmmoLine($weapon, $line);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'destination_post_id' => ['nullable', 'integer', 'exists:posts,id'],
        ]);

        $destination = isset($data['destination_post_id'])
            ? $this->resolveArmerillo($user, (int) $data['destination_post_id'])
            : null;

        $this->material->returnAmmo($line, (int) $data['quantity'], $user, $destination);

        return redirect()->route('weapons.show', $weapon)->with('status', __('Munición devuelta al armerillo.'));
    }

    public function writeOffAmmo(Request $request, Weapon $weapon, WeaponAmmunitionLine $line)
    {
        $user = $this->guardMaterialAction($request, $weapon);
        $this->assertAmmoLine($weapon, $line);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'observation' => ['required', 'string', 'max:500'],
        ]);

        $this->material->writeOffAmmo($line, (int) $data['quantity'], $data['observation'], $user);

        return redirect()->route('weapons.show', $weapon)->with('status', __('Munición dada de baja.'));
    }

    public function swapAmmo(Request $request, Weapon $weapon, WeaponAmmunitionLine $line)
    {
        $user = $this->guardMaterialAction($request, $weapon);
        $this->assertAmmoLine($weapon, $line);
        $data = $request->validate([
            'old_disposition' => ['required', Rule::in(['return', 'write_off'])],
            'old_quantity' => ['required', 'integer', 'min:1'],
            'observation' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.stock_id' => ['required', 'integer', 'exists:ammunition_stocks,id'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $this->material->swapAmmoLot(
            $line,
            $data['old_disposition'],
            (int) $data['old_quantity'],
            $data['lines'],
            $data['observation'] ?? null,
            $user,
            null,
        );

        return redirect()->route('weapons.show', $weapon)->with('status', __('Lote de munición cambiado.'));
    }

    public function addProviders(Request $request, Weapon $weapon)
    {
        $user = $this->guardMaterialAction($request, $weapon);
        $data = $request->validate([
            'provider_lines' => ['required', 'array', 'min:1'],
            'provider_lines.*.stock_id' => ['required', 'integer', 'exists:provider_stocks,id'],
            'provider_lines.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $this->material->addProviders($weapon, $data['provider_lines'], $user);

        return redirect()->route('weapons.show', $weapon)->with('status', __('Proveedores agregados al arma.'));
    }

    public function returnProvider(Request $request, Weapon $weapon, WeaponProviderLine $line)
    {
        $user = $this->guardMaterialAction($request, $weapon);
        $this->assertProviderLine($weapon, $line);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'destination_post_id' => ['nullable', 'integer', 'exists:posts,id'],
        ]);

        $destination = isset($data['destination_post_id'])
            ? $this->resolveArmerillo($user, (int) $data['destination_post_id'])
            : null;

        $this->material->returnProvider($line, (int) $data['quantity'], $user, $destination);

        return redirect()->route('weapons.show', $weapon)->with('status', __('Proveedores devueltos al armerillo.'));
    }

    public function writeOffProvider(Request $request, Weapon $weapon, WeaponProviderLine $line)
    {
        $user = $this->guardMaterialAction($request, $weapon);
        $this->assertProviderLine($weapon, $line);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'observation' => ['required', 'string', 'max:500'],
        ]);

        $this->material->writeOffProvider($line, (int) $data['quantity'], $data['observation'], $user);

        return redirect()->route('weapons.show', $weapon)->with('status', __('Proveedores dados de baja.'));
    }

    private function guardMaterialAction(Request $request, Weapon $weapon): \App\Models\User
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $activeClientAssignment = $weapon->activeClientAssignment()->first();
        if (! $activeClientAssignment) {
            abort(422, __('El arma no tiene destino operativo activo.'));
        }

        $this->authorizeInternalAssignment($weapon, $user, $activeClientAssignment->responsible_user_id);

        if ($msg = $weapon->forMaintenanceBlockMessage()) {
            abort(422, $msg);
        }

        if ($msg = $weapon->pendingTransferBlockMessage($user)) {
            abort(422, $msg);
        }

        if (! $weapon->activePostAssignment()->exists() && ! $weapon->activeWorkerAssignment()->exists()) {
            abort(422, __('Primero asigne el arma a un puesto o trabajador.'));
        }

        return $user;
    }

    private function assertAmmoLine(Weapon $weapon, WeaponAmmunitionLine $line): void
    {
        abort_unless((int) $line->weapon_id === (int) $weapon->id && $line->is_active, 404);
    }

    private function assertProviderLine(Weapon $weapon, WeaponProviderLine $line): void
    {
        abort_unless((int) $line->weapon_id === (int) $weapon->id && $line->is_active, 404);
    }

    private function resolveArmerillo($user, int $postId): Post
    {
        $destination = Post::query()->findOrFail($postId);
        abort_unless(
            $destination->custody_role === PostCustodyRole::ARMERILLO && $destination->archived_at === null,
            422,
            __('Seleccione un armerillo activo.'),
        );
        abort_unless($this->custody->isArmerilloVisibleTo($user, $destination), 403, __('No puede usar ese armerillo.'));

        return $destination;
    }

    private function authorizeInternalAssignment(Weapon $weapon, $user, ?int $responsibleUserId): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if (!$user->isResponsibleLevelOne()) {
            abort(403);
        }

        if (!$responsibleUserId || $responsibleUserId !== $user->id) {
            abort(403);
        }
    }

    private function ensureClientMatches($user, int $targetClientId, int $weaponClientId, string $label): void
    {
        if ($targetClientId !== $weaponClientId) {
            abort(403, 'El destino interno debe pertenecer al cliente actual.');
        }

        if ($user->isAdmin()) {
            return;
        }

        $inPortfolio = $user->clients()->whereKey($targetClientId)->exists();
        if (!$inPortfolio) {
            abort(403, 'El cliente no pertenece a sus asignaciones.');
        }
    }

    private function closeActiveAssignments(Weapon $weapon): bool
    {
        $now = now()->toDateString();
        $closed = false;

        $activePost = $weapon->activePostAssignment()->first();
        if ($activePost) {
            $activePost->update([
                'end_at' => $now,
                'is_active' => null,
            ]);
            $closed = true;
        }

        $activeWorker = $weapon->activeWorkerAssignment()->first();
        if ($activeWorker) {
            $activeWorker->update([
                'end_at' => $now,
                'is_active' => null,
            ]);
            $closed = true;
        }

        return $closed;
    }

    private function currentInternalState(Weapon $weapon): array
    {
        $activePost = $weapon->activePostAssignment()->first();
        $activeWorker = $weapon->activeWorkerAssignment()->first();

        return [
            'post_id' => $activePost?->post_id,
            'post_assignment_id' => $activePost?->id,
            'worker_id' => $activeWorker?->worker_id,
            'worker_assignment_id' => $activeWorker?->id,
        ];
    }

    private function logInternalAssignment($user, Weapon $weapon, string $action, array $before, array $after): void
    {
        AuditLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'auditable_type' => Weapon::class,
            'auditable_id' => $weapon->id,
            'before' => $before,
            'after' => $after,
        ]);
    }
}
