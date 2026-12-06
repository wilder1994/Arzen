<?php

namespace App\Services;

use App\Events\AssignmentChanged;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Post;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponPostAssignment;
use App\Models\WeaponTransfer;
use App\Support\Installations\InstallationAudit;
use App\Support\MapCoordinates;
use App\Support\PostCustodyRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WeaponCustodyService
{
    public function __construct(
        private readonly ResponsibleCustodyPostService $custodyPosts,
        private readonly WeaponHistoryService $weaponHistory,
        private readonly WeaponLegacyCustodyIncidentService $legacyIncidents,
        private readonly AmmunitionStockService $ammunition,
        private readonly SupplierService $suppliers,
        private readonly ProviderStockService $providers,
        private readonly OwnCompanyClientService $ownCompany,
        private readonly WeaponTransferDispatchService $dispatch,
        private readonly WeaponAssignmentService $assignments,
    ) {}

    public function moveToArmerillo(Weapon $weapon, User $actor, Post $post, ?string $reason = null): void
    {
        $this->assertCanLeaveMaintenance($weapon);
        $this->sendToArmerillo(
            $weapon,
            $actor,
            $post,
            false,
            $reason ?: __('Arma enviada al armerillo :name.', ['name' => $post->name]),
        );
    }

    /**
     * @return bool true si quedó pendiente de aceptación
     */
    public function moveToParaMantenimiento(Weapon $weapon, User $actor, ?Post $post = null, ?string $reason = null): bool
    {
        if ($msg = $weapon->pendingTransferBlockMessage($actor)) {
            throw new RuntimeException($msg);
        }

        $destination = $post ?? $this->resolveInstallationArmerillo($weapon, $actor);
        if (! $destination) {
            throw new RuntimeException(__('Seleccione un armerillo de destino.'));
        }

        $this->assertVisibleArmerillo($actor, $destination);

        if ($this->needsCentralAcceptance($actor, $destination)) {
            $this->requestCentralMaintenance($weapon, $actor, $destination, $reason);

            return true;
        }

        $this->executeParaMantenimiento(
            $weapon,
            $actor,
            $destination,
            $reason ?: __('Arma en el armerillo :name, para mantenimiento.', ['name' => $destination->name]),
        );

        return false;
    }

    public function moveToArmero(Weapon $weapon, User $actor, Supplier $supplier, string $description): void
    {
        $this->assertCanLeaveMaintenance($weapon);
        $responsible = $this->custodyPosts->resolveResponsibleForWeapon($weapon);
        $this->authorizeActor($actor, $responsible);
        $client = $this->custodyPosts->resolveClientForWeapon($weapon);

        if ($supplier->type !== Supplier::TYPE_ARMERO || $supplier->isArchived()) {
            throw new RuntimeException(__('El proveedor seleccionado no es un armero activo.'));
        }

        if (! $actor->isAdmin() && ! $supplier->responsables()->whereKey($responsible->id)->exists()) {
            throw new RuntimeException(__('El armero seleccionado no está asignado a este responsable.'));
        }

        $summary = $this->ammunition->summary($weapon);
        $providerCount = $weapon->activePostAssignment?->provider_count ?? $weapon->activeWorkerAssignment?->provider_count;
        $post = $this->suppliers->place($supplier, $client, $responsible);

        $this->assignWeaponToPostOnly($weapon, $actor, $post, $description, false);

        $this->suppliers->record($supplier, $actor, 'enviado', $description, $weapon, $providerCount);

        if ($summary) {
            $weapon->histories()->create([
                'user_id' => $actor->id,
                'kind' => \App\Models\WeaponHistory::KIND_NOTE,
                'body' => __('Munición que viaja con el arma: :summary. Proveedores: :count.', [
                    'summary' => $summary,
                    'count' => $providerCount ?? 0,
                ]),
            ]);
        }
    }

    public function receiveFromSupplier(Weapon $weapon, User $actor, Supplier $supplier, string $description): void
    {
        $post = $weapon->activePostAssignment?->post;

        if (! $post || (int) $post->supplier_id !== (int) $supplier->id) {
            throw new RuntimeException(__('El arma no está en este proveedor.'));
        }

        DB::transaction(function () use ($weapon) {
            $this->closeActiveAssignments($weapon);
        });

        $this->suppliers->record($supplier, $actor, 'recibido', $description, $weapon);
        $this->weaponHistory->recordInternalAssignment(
            $weapon,
            $actor,
            $post,
            null,
            $description,
            null,
            null,
            true,
        );
    }

    public function canAcceptMaintenanceTransfer(User $user, WeaponTransfer $transfer): bool
    {
        if (! $transfer->isForMaintenance() || $transfer->status !== WeaponTransfer::STATUS_PENDING) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ((int) $transfer->to_user_id === (int) $user->id) {
            return true;
        }

        return $this->ownCompany->isOwnCompanyResponsible($user);
    }

    public function isArmerilloVisibleTo(User $actor, Post $post): bool
    {
        if ($post->custody_role !== PostCustodyRole::ARMERILLO || $post->isArchived()) {
            return false;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        if ($this->ownCompany->isCentralArmerillo($post)) {
            return true;
        }

        return $actor->clients()->whereKey($post->client_id)->exists();
    }

    public function visibleArmerillosQuery(User $actor): Builder
    {
        $query = Post::query()
            ->active()
            ->where('custody_role', PostCustodyRole::ARMERILLO);

        if ($actor->isAdmin()) {
            return $query;
        }

        $central = $this->ownCompany->ensureCentralArmerillo();
        $clientIds = $actor->clients()->pluck('clients.id');

        return $query->where(function (Builder $inner) use ($clientIds, $central) {
            $inner->whereIn('client_id', $clientIds);
            if ($central) {
                $inner->orWhere('id', $central->id);
            }
        });
    }

    /**
     * Reubicación inmediata al archivar: sin aceptación pendiente y permitiendo cambio de cliente.
     */
    public function relocateForArchive(Weapon $weapon, User $actor, Post $destination, bool $forMaintenance, string $reason): void
    {
        if ($msg = $weapon->pendingTransferBlockMessage($actor)) {
            throw new RuntimeException($msg);
        }

        $this->assertVisibleArmerillo($actor, $destination);

        if (! MapCoordinates::isFilled($destination->latitude, $destination->longitude)) {
            throw new RuntimeException(__('El puesto debe tener ubicación definida. Edite el puesto en el mapa.'));
        }

        $responsible = $this->custodyPosts->resolveResponsibleForWeapon($weapon);
        $this->authorizeActor($actor, $responsible);

        DB::transaction(function () use ($weapon, $actor, $destination, $forMaintenance, $reason) {
            $activeClient = $weapon->activeClientAssignment()->first();
            if (! $activeClient) {
                throw new RuntimeException(__('El arma no tiene destino operativo activo.'));
            }

            if ((int) $destination->client_id !== (int) $activeClient->client_id) {
                $newResponsible = $this->resolveArchiveDestinationResponsible($destination, $actor);
                $this->assignments->assignClient(
                    $weapon,
                    (int) $destination->client_id,
                    $newResponsible,
                    $actor,
                    now()->toDateString(),
                    $reason,
                );
                $weapon->unsetRelation('activeClientAssignment');
            }

            $this->moveProvidersWithWeapon($weapon, $destination, $actor);
            $this->ammunition->transferTo($weapon, $destination, $actor);
            $this->assignWeaponToPostOnly($weapon, $actor, $destination, $reason, $forMaintenance);
        });
    }

    private function executeParaMantenimiento(Weapon $weapon, User $actor, Post $post, string $reason): void
    {
        $responsible = $this->custodyPosts->resolveResponsibleForWeapon($weapon);
        $this->authorizeActor($actor, $responsible);

        if ($post->custody_role !== PostCustodyRole::ARMERILLO || $post->isArchived()) {
            throw new RuntimeException(__('Seleccione un armerillo activo.'));
        }

        if (! MapCoordinates::isFilled($post->latitude, $post->longitude)) {
            throw new RuntimeException(__('El puesto debe tener ubicación definida. Edite el puesto en el mapa.'));
        }

        $activeClient = $weapon->activeClientAssignment()->first();
        if (! $activeClient) {
            throw new RuntimeException(__('El arma no tiene destino operativo activo.'));
        }

        DB::transaction(function () use ($weapon, $actor, $post, $reason, $activeClient) {
            if ((int) $post->client_id !== (int) $activeClient->client_id) {
                if (! $this->ownCompany->isCentralArmerillo($post)) {
                    throw new RuntimeException(__('El puesto de custodia debe pertenecer al cliente operativo del arma.'));
                }

                $own = Client::ownCompany();
                if (! $own) {
                    throw new RuntimeException(__('Mi empresa no está configurada.'));
                }

                $acceptor = $this->ownCompany->centralAcceptor($post) ?? $actor;
                $this->assignments->assignClient(
                    $weapon,
                    (int) $own->id,
                    $acceptor,
                    $actor,
                    now()->toDateString(),
                    $reason,
                );
                $weapon->unsetRelation('activeClientAssignment');
            }

            $this->moveProvidersWithWeapon($weapon, $post, $actor);
            $this->ammunition->transferTo($weapon, $post, $actor);
            $this->assignWeaponToPostOnly($weapon, $actor, $post, $reason, true);
        });

        $post->loadMissing('installation');
        if ($post->installation) {
            InstallationAudit::movement($actor->id, $post->installation, $reason.' '.__('Serie :serial.', [
                'serial' => $weapon->serial_number,
            ]));
        }
    }

    private function requestCentralMaintenance(Weapon $weapon, User $actor, Post $destination, ?string $reason): void
    {
        $responsible = $this->custodyPosts->resolveResponsibleForWeapon($weapon);
        $this->authorizeActor($actor, $responsible);

        $acceptor = $this->ownCompany->centralAcceptor($destination);
        if (! $acceptor) {
            throw new RuntimeException(__('No hay destinatario para aceptar en Mi empresa.'));
        }

        $activeClient = $weapon->activeClientAssignment()->first();
        if (! $activeClient) {
            throw new RuntimeException(__('El arma no tiene destino operativo activo.'));
        }

        $note = $reason ?: __('Solicitud para mantenimiento en :name.', ['name' => $destination->name]);

        DB::transaction(function () use ($weapon, $actor, $destination, $acceptor, $activeClient, $note) {
            $providerAvailable = (int) ($weapon->activePostAssignment?->provider_count
                ?? $weapon->activeWorkerAssignment?->provider_count
                ?? 0);

            $transfer = WeaponTransfer::create([
                'weapon_id' => $weapon->id,
                'from_user_id' => $activeClient->responsible_user_id,
                'to_user_id' => $acceptor->id,
                'requested_by' => $actor->id,
                'from_client_id' => $activeClient->client_id,
                'new_client_id' => null,
                'status' => WeaponTransfer::STATUS_PENDING,
                'requested_at' => now(),
                'note' => $note,
                'ammo_count' => null,
                'provider_count' => $providerAvailable > 0 ? $providerAvailable : null,
                'for_maintenance' => true,
                'destination_post_id' => $destination->id,
            ]);

            if ($providerAvailable > 0) {
                $this->dispatch->holdProviders($transfer, $weapon, $providerAvailable, $actor);
            }

            $ammoCount = $this->dispatch->reserveWeaponAmmunition($transfer, $weapon, null, $actor);
            if ($ammoCount > 0) {
                $transfer->update(['ammo_count' => $ammoCount]);
            }

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'maintenance_transfer_requested',
                'auditable_type' => WeaponTransfer::class,
                'auditable_id' => $transfer->id,
                'before' => null,
                'after' => [
                    'weapon_id' => $weapon->id,
                    'destination_post_id' => $destination->id,
                    'for_maintenance' => true,
                ],
            ]);

            $this->weaponHistory->recordTransfer(
                $weapon,
                $actor,
                __('Solicitud para mantenimiento pendiente.'),
                $note,
                __('Destino: :name', ['name' => $destination->name]),
            );
        });
    }

    private function sendToArmerillo(Weapon $weapon, User $actor, Post $post, bool $forMaintenance, string $reason): void
    {
        $responsible = $this->custodyPosts->resolveResponsibleForWeapon($weapon);
        $this->authorizeActor($actor, $responsible);
        $this->custodyPosts->resolveClientForWeapon($weapon);

        if ($post->custody_role !== PostCustodyRole::ARMERILLO || $post->isArchived()) {
            throw new RuntimeException(__('Seleccione un armerillo activo.'));
        }

        $this->assertVisibleArmerillo($actor, $post);

        if (! $forMaintenance) {
            $this->moveProvidersWithWeapon($weapon, $post, $actor);
        }

        $this->ammunition->transferTo($weapon, $post, $actor);
        $this->assignWeaponToPostOnly($weapon, $actor, $post, $reason, $forMaintenance);

        $post->loadMissing('installation');
        if ($post->installation) {
            InstallationAudit::movement($actor->id, $post->installation, $reason.' '.__('Serie :serial.', [
                'serial' => $weapon->serial_number,
            ]));
        }
    }

    private function assignWeaponToPostOnly(
        Weapon $weapon,
        User $actor,
        Post $post,
        string $reason,
        bool $forMaintenance = false,
        bool $clientAlreadyAligned = false,
    ): void {
        if ($msg = $weapon->pendingTransferBlockMessage($actor)) {
            throw new RuntimeException($msg);
        }

        $activeClientAssignment = $weapon->activeClientAssignment()->first();
        if (! $activeClientAssignment) {
            throw new RuntimeException(__('El arma no tiene destino operativo activo.'));
        }

        if (! $clientAlreadyAligned && (int) $post->client_id !== (int) $activeClientAssignment->client_id) {
            throw new RuntimeException(__('El puesto de custodia debe pertenecer al cliente operativo del arma.'));
        }

        if (! MapCoordinates::isFilled($post->latitude, $post->longitude)) {
            throw new RuntimeException(__('El puesto debe tener ubicación definida. Edite el puesto en el mapa.'));
        }

        $hadActiveInternal = $weapon->activePostAssignment()->exists() || $weapon->activeWorkerAssignment()->exists();
        $startAt = now()->toDateString();

        DB::transaction(function () use ($weapon, $actor, $post, $reason, $startAt, $hadActiveInternal, $forMaintenance) {
            $before = $this->currentInternalState($weapon);
            $this->closeActiveAssignments($weapon);

            $assignment = WeaponPostAssignment::create([
                'weapon_id' => $weapon->id,
                'post_id' => $post->id,
                'assigned_by' => $actor->id,
                'start_at' => $startAt,
                'is_active' => true,
                'for_maintenance' => $forMaintenance,
                'reason' => $reason,
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'internal_assigned_post',
                'auditable_type' => Weapon::class,
                'auditable_id' => $weapon->id,
                'before' => $before,
                'after' => [
                    'post_id' => $post->id,
                    'assignment_id' => $assignment->id,
                    'custody_role' => $post->custody_role,
                    'for_maintenance' => $forMaintenance,
                    'start_at' => $startAt,
                ],
            ]);

            $this->weaponHistory->recordInternalAssignment(
                $weapon,
                $actor,
                $post,
                null,
                $reason,
                null,
                null,
                $hadActiveInternal,
            );

            if (filled($post->custody_role)) {
                $this->legacyIncidents->closeOpenLegacyIncidents($weapon, $actor, (string) $post->custody_role);
            }
        });

        app()->terminating(function () use ($weapon, $activeClientAssignment, $post): void {
            event(new AssignmentChanged('assigned', $weapon->id, [
                'client_id' => $activeClientAssignment->client_id,
                'post_id' => $post->id,
                'worker_id' => null,
                'custody_role' => $post->custody_role,
            ]));
        });
    }

    private function moveProvidersWithWeapon(Weapon $weapon, Post $destination, User $actor): void
    {
        $this->providers->transferTo($weapon, $destination, $actor);
    }

    private function resolveInstallationArmerillo(Weapon $weapon, User $actor): ?Post
    {
        $installationId = $weapon->activePostAssignment?->post?->installation_id;
        if (! $installationId) {
            return null;
        }

        $candidates = Post::query()
            ->active()
            ->where('installation_id', $installationId)
            ->where('custody_role', PostCustodyRole::ARMERILLO)
            ->orderBy('name')
            ->get()
            ->filter(fn (Post $post): bool => $this->isArmerilloVisibleTo($actor, $post))
            ->values();

        return $candidates->count() === 1 ? $candidates->first() : null;
    }

    private function needsCentralAcceptance(User $actor, Post $destination): bool
    {
        if (! $this->ownCompany->isCentralArmerillo($destination)) {
            return false;
        }

        if ($actor->isAdmin()) {
            return false;
        }

        if ($this->ownCompany->isOwnCompanyResponsible($actor)) {
            return false;
        }

        if ((int) $destination->owner_responsible_user_id === (int) $actor->id) {
            return false;
        }

        return true;
    }

    private function assertVisibleArmerillo(User $actor, Post $post): void
    {
        if ($post->custody_role !== PostCustodyRole::ARMERILLO || $post->isArchived()) {
            throw new RuntimeException(__('Seleccione un armerillo activo.'));
        }

        if (! $this->isArmerilloVisibleTo($actor, $post)) {
            throw new RuntimeException(__('No tiene acceso a ese armerillo.'));
        }
    }

    private function resolveArchiveDestinationResponsible(Post $destination, User $actor): User
    {
        if ($destination->owner_responsible_user_id) {
            $owner = User::query()->find($destination->owner_responsible_user_id);
            if ($owner) {
                return $owner;
            }
        }

        if ($actor->isAdmin() || $actor->isCustodyResponsibleForClient((int) $destination->client_id)) {
            return $actor;
        }

        $fallback = $this->ownCompany->centralAcceptor($destination);
        if ($fallback) {
            return $fallback;
        }

        throw new RuntimeException(__('No hay responsable válido para el armerillo de destino.'));
    }

    private function assertCanLeaveMaintenance(Weapon $weapon): void
    {
        if ($weapon->activePostAssignment?->for_maintenance) {
            throw new RuntimeException(__('El arma está para mantenimiento y no se puede reasignar desde aquí.'));
        }
    }

    private function authorizeActor(User $actor, User $responsible): void
    {
        if ($actor->isAdmin()) {
            return;
        }

        if ((int) $actor->id !== (int) $responsible->id) {
            throw new RuntimeException(__('No tiene permiso para mover armas de este responsable.'));
        }

        if ($actor->isResponsibleLevelOne()) {
            return;
        }

        throw new RuntimeException(__('No tiene permiso para mover armas de este responsable.'));
    }

    private function closeActiveAssignments(Weapon $weapon): void
    {
        $now = now()->toDateString();

        $activePost = $weapon->activePostAssignment()->first();
        if ($activePost) {
            $activePost->update([
                'end_at' => $now,
                'is_active' => null,
            ]);
        }

        $activeWorker = $weapon->activeWorkerAssignment()->first();
        if ($activeWorker) {
            $activeWorker->update([
                'end_at' => $now,
                'is_active' => null,
            ]);
        }
    }

    /**
     * @return array{post_id: int|null, worker_id: int|null}
     */
    private function currentInternalState(Weapon $weapon): array
    {
        return [
            'post_id' => $weapon->activePostAssignment?->post_id,
            'worker_id' => $weapon->activeWorkerAssignment?->worker_id,
        ];
    }
}
