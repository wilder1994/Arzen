<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\File;
use App\Models\IncidentModality;
use App\Models\IncidentType;
use App\Models\Position;
use App\Models\Post;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponClientAssignment;
use App\Models\WeaponDocument;
use App\Models\WeaponIncident;
use App\Models\WeaponPostAssignment;
use App\Models\WeaponTransfer;
use App\Models\WeaponWorkerAssignment;
use App\Models\Worker;
use App\Support\PostCustodyRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class DemoDataSeeder extends Seeder
{
    public const RESPONSIBLE_PASSWORD = 'ArzenLocal.2026';

    public function run(): void
    {
        if (Weapon::query()->where('serial_number', 'like', 'DEMO-%')->exists()) {
            $this->command?->warn('Los datos de prueba DEMO ya existen. No se duplicaron.');

            return;
        }

        $admin = User::query()->where('email', 'admin@arzen.com')->firstOrFail();
        $position = Position::query()->firstOrCreate(
            ['name' => 'Vigilante'],
            ['is_active' => true, 'sort_order' => 10]
        );

        $norte = $this->responsible('Responsable Norte', 'Carlos', 'Rueda', 'responsable.norte@arzen.local', '1001001001');
        $sur = $this->responsible('Responsable Sur', 'Laura', 'Mejia', 'responsable.sur@arzen.local', '1001001002');

        $clientNorte = $this->client('Seguridad Norte SAS', '900111001-1', 'Calle 10 # 20-30', 4.7110, -74.0721);
        $clientSur = $this->client('Seguridad Sur SAS', '900111002-2', 'Carrera 15 # 40-50', 4.6097, -74.0817);

        $norte->clients()->syncWithoutDetaching([$clientNorte->id]);
        $sur->clients()->syncWithoutDetaching([$clientSur->id]);

        $postsNorte = $this->postsFor($clientNorte, $norte, 'Norte');
        $postsSur = $this->postsFor($clientSur, $sur, 'Sur');

        $workerNorteA = $this->worker($clientNorte, $postsNorte['operativo'], $norte, $position, 'Andres Norte', '80010001');
        $workerNorteB = $this->worker($clientNorte, $postsNorte['operativo'], $norte, $position, 'Diana Norte', '80010002');
        $workerSurA = $this->worker($clientSur, $postsSur['operativo'], $sur, $position, 'Miguel Sur', '80020001');
        $workerSurB = $this->worker($clientSur, $postsSur['operativo'], $sur, $position, 'Sofia Sur', '80020002');

        $today = now()->startOfDay();

        $definitions = [
            ['serial' => 'DEMO-01', 'owner' => $norte, 'client' => $clientNorte, 'post' => $postsNorte['operativo'], 'worker' => $workerNorteA, 'valid_until' => $today->copy()->addDays(400), 'kind' => 'vigente'],
            ['serial' => 'DEMO-02', 'owner' => $norte, 'client' => $clientNorte, 'post' => $postsNorte['operativo'], 'worker' => $workerNorteB, 'valid_until' => $today->copy()->addDays(280), 'kind' => 'vigente'],
            ['serial' => 'DEMO-03', 'owner' => $norte, 'client' => $clientNorte, 'post' => $postsNorte['operativo'], 'worker' => null, 'valid_until' => Carbon::parse('2026-12-28'), 'kind' => 'por_vencer'],
            ['serial' => 'DEMO-04', 'owner' => $norte, 'client' => $clientNorte, 'post' => $postsNorte['operativo'], 'worker' => $workerNorteA, 'valid_until' => $today->copy()->addDays(35), 'kind' => 'por_vencer'],
            ['serial' => 'DEMO-05', 'owner' => $norte, 'client' => $clientNorte, 'post' => $postsNorte['operativo'], 'worker' => null, 'valid_until' => Carbon::parse('2026-03-15'), 'kind' => 'vencida'],
            ['serial' => 'DEMO-06', 'owner' => $norte, 'client' => $clientNorte, 'post' => $postsNorte['operativo'], 'worker' => $workerNorteB, 'valid_until' => Carbon::parse('2026-08-10'), 'kind' => 'vencida'],
            ['serial' => 'DEMO-07', 'owner' => $norte, 'client' => $clientNorte, 'post' => $postsNorte['operativo'], 'worker' => $workerNorteA, 'valid_until' => $today->copy()->addDays(360), 'kind' => 'vigente'],
            ['serial' => 'DEMO-08', 'owner' => $norte, 'client' => $clientNorte, 'post' => $postsNorte['operativo'], 'worker' => null, 'valid_until' => $today->copy()->addDays(340), 'kind' => 'vigente'],
            ['serial' => 'DEMO-09', 'owner' => $norte, 'client' => $clientNorte, 'post' => $postsNorte['mantenimiento'], 'worker' => null, 'valid_until' => $today->copy()->addDays(320), 'kind' => 'mantenimiento'],
            ['serial' => 'DEMO-10', 'owner' => $norte, 'client' => $clientNorte, 'post' => $postsNorte['armero'], 'worker' => null, 'valid_until' => $today->copy()->addDays(310), 'kind' => 'armero'],
            ['serial' => 'DEMO-11', 'owner' => $sur, 'client' => $clientSur, 'post' => $postsSur['operativo'], 'worker' => $workerSurA, 'valid_until' => $today->copy()->addDays(390), 'kind' => 'vigente'],
            ['serial' => 'DEMO-12', 'owner' => $sur, 'client' => $clientSur, 'post' => $postsSur['operativo'], 'worker' => $workerSurB, 'valid_until' => $today->copy()->addDays(105), 'kind' => 'preventiva'],
            ['serial' => 'DEMO-13', 'owner' => $sur, 'client' => $clientSur, 'post' => $postsSur['operativo'], 'worker' => null, 'valid_until' => $today->copy()->addDays(50), 'kind' => 'por_vencer'],
            ['serial' => 'DEMO-14', 'owner' => $sur, 'client' => $clientSur, 'post' => $postsSur['operativo'], 'worker' => $workerSurA, 'valid_until' => Carbon::parse('2026-06-20'), 'kind' => 'vencida'],
            ['serial' => 'DEMO-15', 'owner' => $sur, 'client' => $clientSur, 'post' => $postsSur['operativo'], 'worker' => null, 'valid_until' => Carbon::parse('2026-11-18'), 'kind' => 'vencida'],
            ['serial' => 'DEMO-16', 'owner' => $sur, 'client' => $clientSur, 'post' => $postsSur['operativo'], 'worker' => $workerSurB, 'valid_until' => $today->copy()->addDays(350), 'kind' => 'vigente'],
            ['serial' => 'DEMO-17', 'owner' => $sur, 'client' => $clientSur, 'post' => $postsSur['operativo'], 'worker' => $workerSurA, 'valid_until' => $today->copy()->addDays(330), 'kind' => 'vigente'],
            ['serial' => 'DEMO-18', 'owner' => $sur, 'client' => $clientSur, 'post' => $postsSur['operativo'], 'worker' => null, 'valid_until' => $today->copy()->addDays(300), 'kind' => 'vigente'],
            ['serial' => 'DEMO-19', 'owner' => $sur, 'client' => $clientSur, 'post' => $postsSur['mantenimiento'], 'worker' => null, 'valid_until' => $today->copy()->addDays(290), 'kind' => 'mantenimiento'],
            ['serial' => 'DEMO-20', 'owner' => $sur, 'client' => $clientSur, 'post' => $postsSur['armero'], 'worker' => null, 'valid_until' => $today->copy()->addDays(270), 'kind' => 'armero'],
        ];

        $weapons = [];
        foreach ($definitions as $index => $definition) {
            $weapons[$definition['serial']] = $this->weapon($admin, $index + 1, $definition);
        }

        $this->incident($weapons['DEMO-07'], 'hurtada', WeaponIncident::STATUS_OPEN, $norte, $today->copy()->subDays(4), null, null);
        $this->incident($weapons['DEMO-08'], 'perdida', WeaponIncident::STATUS_IN_PROGRESS, $norte, $today->copy()->subDays(18), null, null);
        $this->incident($weapons['DEMO-16'], 'incautada', WeaponIncident::STATUS_OPEN, $sur, $today->copy()->subDays(42), null, null);
        $this->incident($weapons['DEMO-18'], 'dar_de_baja', WeaponIncident::STATUS_IN_PROGRESS, $sur, $today->copy()->subDays(110), null, null);

        $this->incident($weapons['DEMO-01'], 'hurtada', WeaponIncident::STATUS_RESOLVED, $norte, Carbon::parse('2026-02-12'), Carbon::parse('2026-03-04'), WeaponIncident::OUTCOME_REINTEGRATED);
        $this->incident($weapons['DEMO-02'], 'perdida', WeaponIncident::STATUS_RESOLVED, $norte, Carbon::parse('2026-04-08'), Carbon::parse('2026-05-02'), WeaponIncident::OUTCOME_REINTEGRATED);
        $this->incident($weapons['DEMO-11'], 'incautada', WeaponIncident::STATUS_RESOLVED, $sur, Carbon::parse('2026-07-14'), Carbon::parse('2026-08-01'), WeaponIncident::OUTCOME_REINTEGRATED);
        $this->incident($weapons['DEMO-17'], 'dar_de_baja', WeaponIncident::STATUS_RESOLVED, $sur, Carbon::parse('2026-09-09'), Carbon::parse('2026-10-03'), WeaponIncident::OUTCOME_REINTEGRATED);
        $this->incident($weapons['DEMO-04'], 'hurtada', WeaponIncident::STATUS_RESOLVED, $norte, Carbon::parse('2026-11-06'), Carbon::parse('2026-11-21'), WeaponIncident::OUTCOME_REINTEGRATED);
        $this->incident($weapons['DEMO-13'], 'perdida', WeaponIncident::STATUS_CANCELLED, $sur, Carbon::parse('2026-12-02'), Carbon::parse('2026-12-08'), null);

        $this->transfer($weapons['DEMO-02'], $norte, $sur, $clientNorte, $clientSur, WeaponTransfer::STATUS_PENDING, Carbon::parse('2026-12-16'), null);
        $this->transfer($weapons['DEMO-11'], $sur, $norte, $clientSur, $clientNorte, WeaponTransfer::STATUS_ACCEPTED, Carbon::parse('2026-05-10'), Carbon::parse('2026-05-12'));
        $this->transfer($weapons['DEMO-01'], $norte, $sur, $clientNorte, $clientSur, WeaponTransfer::STATUS_ACCEPTED, Carbon::parse('2026-09-03'), Carbon::parse('2026-09-04'));
        $this->transfer($weapons['DEMO-17'], $sur, $norte, $clientSur, $clientNorte, WeaponTransfer::STATUS_REJECTED, Carbon::parse('2026-10-11'), Carbon::parse('2026-10-12'));
        $this->transfer($weapons['DEMO-04'], $norte, $sur, $clientNorte, $clientSur, WeaponTransfer::STATUS_CANCELLED, Carbon::parse('2026-11-15'), Carbon::parse('2026-11-16'));
    }

    private function responsible(string $name, string $first, string $last, string $email, string $document): User
    {
        return User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'first_name' => $first,
                'last_name' => $last,
                'document_type' => 'CC',
                'document' => $document,
                'password' => self::RESPONSIBLE_PASSWORD,
                'must_change_password' => false,
                'role' => User::ROLE_RESPONSABLE,
                'account_kind' => User::KIND_PLATFORM,
                'is_active' => true,
            ]
        );
    }

    private function client(string $name, string $nit, string $address, float $lat, float $lng): Client
    {
        return Client::query()->updateOrCreate(
            ['nit' => $nit],
            [
                'party_type' => Client::PARTY_LEGAL,
                'name' => $name,
                'legal_name' => $name,
                'document_type' => 'NIT',
                'address' => $address,
                'city' => 'Bogota',
                'department' => 'Cundinamarca',
                'latitude' => $lat,
                'longitude' => $lng,
                'is_own_company' => false,
            ]
        );
    }

    /**
     * @return array{operativo: Post, mantenimiento: Post, armero: Post}
     */
    private function postsFor(Client $client, User $owner, string $zone): array
    {
        return [
            'operativo' => $this->post($client, $owner, 'Puesto '.$zone, null),
            'mantenimiento' => $this->post($client, $owner, 'Mantenimiento '.$zone, PostCustodyRole::ARMERILLO_PARA_MANTENIMIENTO),
            'armero' => $this->post($client, $owner, 'Armero '.$zone, PostCustodyRole::ARMERO),
        ];
    }

    private function post(Client $client, User $owner, string $name, ?string $custodyRole): Post
    {
        return Post::query()->updateOrCreate(
            ['client_id' => $client->id, 'name' => $name],
            [
                'owner_responsible_user_id' => $owner->id,
                'custody_role' => $custodyRole,
                'address' => $client->address,
                'city' => $client->city,
                'department' => $client->department,
                'latitude' => $client->latitude,
                'longitude' => $client->longitude,
            ]
        );
    }

    private function worker(Client $client, Post $post, User $responsible, Position $position, string $name, string $document): Worker
    {
        return Worker::query()->updateOrCreate(
            ['document' => $document],
            [
                'client_id' => $client->id,
                'post_id' => $post->id,
                'name' => $name,
                'document_type' => 'CC',
                'position_id' => $position->id,
                'responsible_user_id' => $responsible->id,
            ]
        );
    }

    /**
     * @param  array{serial: string, owner: User, client: Client, post: Post, worker: ?Worker, valid_until: Carbon, kind: string}  $definition
     */
    private function weapon(User $admin, int $number, array $definition): Weapon
    {
        $weapon = Weapon::query()->create([
            'internal_code' => sprintf('ARM-%04d', $number),
            'serial_number' => $definition['serial'],
            'weapon_type' => $number % 2 === 0 ? 'Pistola' : 'Revólver',
            'caliber' => $number % 2 === 0 ? '9 mm' : '.38',
            'brand' => $number % 2 === 0 ? 'Glock' : 'Taurus',
            'capacity' => '15',
            'ownership_entity' => 'Mi empresa',
            'permit_type' => 'porte',
            'permit_number' => 'PERM-'.$definition['serial'],
            'notes' => 'Dato de prueba local '.$definition['kind'],
        ]);

        WeaponClientAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'client_id' => $definition['client']->id,
            'responsible_user_id' => $definition['owner']->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'assigned_by' => $admin->id,
        ]);

        WeaponPostAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'post_id' => $definition['post']->id,
            'assigned_by' => $admin->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'for_maintenance' => $definition['kind'] === 'mantenimiento',
            'ammo_count' => 10,
            'provider_count' => 2,
        ]);

        if ($definition['worker'] instanceof Worker) {
            WeaponWorkerAssignment::query()->create([
                'weapon_id' => $weapon->id,
                'worker_id' => $definition['worker']->id,
                'assigned_by' => $admin->id,
                'start_at' => now()->toDateString(),
                'is_active' => true,
                'ammo_count' => 10,
                'provider_count' => 2,
            ]);
        }

        $path = 'weapons/'.$weapon->id.'/documents/revalidacion.pdf';
        Storage::disk('local')->put($path, 'demo-revalidacion-'.$definition['serial']);

        $file = File::query()->create([
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'revalidacion-'.$definition['serial'].'.pdf',
            'mime_type' => 'application/pdf',
            'size' => 32,
            'uploaded_by' => $admin->id,
        ]);

        WeaponDocument::query()->create([
            'weapon_id' => $weapon->id,
            'file_id' => $file->id,
            'document_name' => 'Revalidacion',
            'document_number' => 'REV-'.$definition['serial'],
            'valid_until' => $definition['valid_until']->toDateString(),
            'status' => 'Sin novedad',
            'is_renewal' => true,
            'is_permit' => false,
        ]);

        return $weapon;
    }

    private function incident(
        Weapon $weapon,
        string $typeCode,
        string $status,
        User $reporter,
        Carbon $reportedAt,
        ?Carbon $resolvedAt,
        ?string $outcome
    ): void {
        $type = IncidentType::query()->where('code', $typeCode)->firstOrFail();
        $modalityId = IncidentModality::query()
            ->where('incident_type_id', $type->id)
            ->orderBy('sort_order')
            ->value('id');

        WeaponIncident::query()->create([
            'weapon_id' => $weapon->id,
            'incident_type_id' => $type->id,
            'incident_modality_id' => $modalityId,
            'status' => $status,
            'observation' => 'Novedad de prueba '.$type->name,
            'event_at' => $reportedAt,
            'reported_at' => $reportedAt,
            'reported_by' => $reporter->id,
            'resolved_at' => $resolvedAt,
            'resolved_by' => $resolvedAt ? $reporter->id : null,
            'resolution_note' => $resolvedAt ? 'Cierre de prueba' : null,
            'closure_outcome' => $outcome,
        ]);
    }

    private function transfer(
        Weapon $weapon,
        User $from,
        User $to,
        Client $fromClient,
        Client $toClient,
        string $status,
        Carbon $requestedAt,
        ?Carbon $answeredAt
    ): void {
        $transfer = new WeaponTransfer([
            'weapon_id' => $weapon->id,
            'from_user_id' => $from->id,
            'to_user_id' => $to->id,
            'requested_by' => $from->id,
            'accepted_by' => $status === WeaponTransfer::STATUS_ACCEPTED ? $to->id : null,
            'from_client_id' => $fromClient->id,
            'new_client_id' => $toClient->id,
            'status' => $status,
            'requested_at' => $requestedAt,
            'answered_at' => $answeredAt,
            'answered_by' => $answeredAt ? $to->id : null,
            'note' => 'Transferencia de prueba',
            'ammo_count' => 10,
            'provider_count' => 2,
        ]);
        $transfer->created_at = $requestedAt;
        $transfer->updated_at = $answeredAt ?? $requestedAt;
        $transfer->save();
    }
}
