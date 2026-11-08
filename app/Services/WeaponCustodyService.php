<?php

namespace App\Services;

use App\Events\AssignmentChanged;
use App\Models\AuditLog;
use App\Models\Post;
use App\Models\User;
use App\Models\Supplier;
use App\Models\Weapon;
use App\Models\WeaponPostAssignment;
use App\Models\WeaponWorkerAssignment;
use App\Support\Installations\InstallationAudit;
use App\Support\MapCoordinates;
use App\Support\PostCustodyRole;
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
    ) {}

    public function moveToArmerillo(Weapon $weapon, User $actor, Post $post, ?string $reason = null): void
    {
        $this->sendToArmerillo($weapon, $actor, $post, false, $reason ?: __('Arma enviada al armerillo :name.', ['name' => $post->name]));
    }

    public function moveToParaMantenimiento(Weapon $weapon, User $actor, Post $post, ?string $reason = null): void
    {
        $this->sendToArmerillo($weapon, $actor, $post, true, $reason ?: __('Arma en el armerillo :name, pendiente de mantenimiento.', ['name' => $post->name]));
    }

    public function moveToArmero(Weapon $weapon, User $actor, Supplier $supplier, string $description): void
    {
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

    private function sendToArmerillo(Weapon $weapon, User $actor, Post $post, bool $forMaintenance, string $reason): void
    {
        $responsible = $this->custodyPosts->resolveResponsibleForWeapon($weapon);
        $this->authorizeActor($actor, $responsible);
        $this->custodyPosts->resolveClientForWeapon($weapon);

        if ($post->custody_role !== PostCustodyRole::ARMERILLO || $post->isArchived()) {
            throw new RuntimeException(__('Seleccione un armerillo activo.'));
        }

        if (! $actor->isAdmin() && ! $actor->clients()->whereKey($post->client_id)->exists()) {
            throw new RuntimeException(__('No tiene acceso a ese armerillo.'));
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

    private function assignWeaponToPostOnly(Weapon $weapon, User $actor, Post $post, string $reason, bool $forMaintenance = false): void
    {
        if ($msg = $weapon->pendingTransferBlockMessage($actor)) {
            throw new RuntimeException($msg);
        }

        $activeClientAssignment = $weapon->activeClientAssignment()->first();
        if (! $activeClientAssignment) {
            throw new RuntimeException(__('El arma no tiene destino operativo activo.'));
        }

        if ((int) $post->client_id !== (int) $activeClientAssignment->client_id) {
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
