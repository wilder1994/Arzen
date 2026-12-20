<?php

namespace Tests\Feature;

use App\Models\AmmunitionStock;
use App\Models\Client;
use App\Models\Installation;
use App\Models\CompanySetting;
use App\Models\Post;
use App\Models\ProviderStock;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponAmmunitionLine;
use App\Models\WeaponBrand;
use App\Models\WeaponCaliber;
use App\Models\WeaponClientAssignment;
use App\Models\WeaponPostAssignment;
use App\Models\WeaponTransfer;
use App\Models\WeaponWorkerAssignment;
use App\Models\Worker;
use App\Services\AmmunitionStockService;
use App\Services\OwnCompanyClientService;
use App\Support\PostCustodyRole;
use Database\Seeders\IncidentModalitySeeder;
use Database\Seeders\IncidentTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeaponMaintenanceCustodyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            IncidentTypeSeeder::class,
            IncidentModalitySeeder::class,
        ]);
    }

    public function test_responsible_search_sees_portfolio_and_central_armerillo(): void
    {
        [$responsible, $client, $safe] = $this->portfolioContext();
        [$central] = $this->centralContext();

        $foreign = Client::query()->create([
            'name' => 'Cliente Ajeno',
            'nit' => '900999888-1',
            'latitude' => 4.7,
            'longitude' => -74.1,
        ]);
        Installation::mainFor($foreign);
        $hidden = Post::query()->create([
            'client_id' => $foreign->id,
            'owner_responsible_user_id' => User::factory()->create(['role' => 'RESPONSABLE'])->id,
            'name' => 'Caja ajena',
            'custody_role' => PostCustodyRole::ARMERILLO,
            'address' => 'Calle X',
            'latitude' => 4.7,
            'longitude' => -74.1,
        ]);

        $ids = collect($this->actingAs($responsible)
            ->getJson(route('armerillos.search'))
            ->assertOk()
            ->json())
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        $this->assertTrue($ids->contains((int) $safe->id));
        $this->assertTrue($ids->contains((int) $central->id));
        $this->assertFalse($ids->contains((int) $hidden->id));
    }

    public function test_admin_search_sees_all_armerillos(): void
    {
        [$responsible, $client, $safe] = $this->portfolioContext();
        [$central] = $this->centralContext();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $foreign = Client::query()->create([
            'name' => 'Cliente Ajeno Admin',
            'nit' => '900999777-1',
            'latitude' => 4.7,
            'longitude' => -74.1,
        ]);
        Installation::mainFor($foreign);
        $other = Post::query()->create([
            'client_id' => $foreign->id,
            'owner_responsible_user_id' => $admin->id,
            'name' => 'Caja remota',
            'custody_role' => PostCustodyRole::ARMERILLO,
            'address' => 'Calle Y',
            'latitude' => 4.71,
            'longitude' => -74.11,
        ]);

        $ids = collect($this->actingAs($admin)
            ->getJson(route('armerillos.search'))
            ->json())
            ->pluck('id');

        $this->assertTrue($ids->contains($safe->id));
        $this->assertTrue($ids->contains($central->id));
        $this->assertTrue($ids->contains($other->id));
    }

    public function test_same_responsible_marks_para_mantenimiento_with_ammo_and_providers(): void
    {
        [$responsible, $client, $safe, $weapon] = $this->weaponOnPostWithMaterial();

        $this->actingAs($responsible)
            ->post(route('weapons.custody.para_mantenimiento', $weapon), ['post_id' => $safe->id])
            ->assertRedirect(route('weapons.show', $weapon))
            ->assertSessionHasNoErrors();

        $weapon->refresh()->load(['activePostAssignment', 'activeWorkerAssignment', 'activeClientAssignment']);

        $this->assertTrue($weapon->activePostAssignment?->for_maintenance);
        $this->assertSame($safe->id, $weapon->activePostAssignment?->post_id);
        $this->assertNull($weapon->activeWorkerAssignment);
        $this->assertSame($client->id, $weapon->activeClientAssignment?->client_id);
        $this->assertFalse($weapon->isOperationalForInventory());
        $this->assertSame(0, (int) WeaponAmmunitionLine::query()->where('weapon_id', $weapon->id)->where('is_active', true)->count());
        $this->assertSame(20, (int) AmmunitionStock::query()->where('post_id', $safe->id)->sum('quantity'));
        $this->assertSame(3, (int) ProviderStock::query()->where('post_id', $safe->id)->sum('quantity'));
        $this->assertSame(0, WeaponTransfer::query()->where('weapon_id', $weapon->id)->where('status', WeaponTransfer::STATUS_PENDING)->count());
    }

    public function test_para_mantenimiento_blocks_reassignment(): void
    {
        [$responsible, $client, $safe, $weapon] = $this->weaponOnPostWithMaterial();

        $this->actingAs($responsible)
            ->post(route('weapons.custody.para_mantenimiento', $weapon), ['post_id' => $safe->id])
            ->assertRedirect();

        $field = Post::query()->create([
            'client_id' => $client->id,
            'owner_responsible_user_id' => $responsible->id,
            'name' => 'Puesto campo',
            'address' => 'Calle 9',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);

        $this->actingAs($responsible)
            ->post(route('weapons.internal_assignments.store', $weapon), ['post_id' => $field->id])
            ->assertSessionHasErrors('assignment');

        $weapon->refresh()->load('activePostAssignment');
        $this->assertTrue($weapon->activePostAssignment?->for_maintenance);
        $this->assertSame($safe->id, $weapon->activePostAssignment?->post_id);
    }

    public function test_other_responsible_to_central_creates_pending_acceptance(): void
    {
        [$central, $ownClient, $adminOwner] = $this->centralContext();
        [$responsible, $client, $safe, $weapon] = $this->weaponOnPostWithMaterial('SER-MAINT-PEND');

        $this->actingAs($responsible)
            ->post(route('weapons.custody.para_mantenimiento', $weapon), ['post_id' => $central->id])
            ->assertRedirect(route('weapons.show', $weapon));

        $transfer = WeaponTransfer::query()
            ->where('weapon_id', $weapon->id)
            ->where('status', WeaponTransfer::STATUS_PENDING)
            ->first();

        $this->assertNotNull($transfer);
        $this->assertTrue($transfer->for_maintenance);
        $this->assertSame($central->id, $transfer->destination_post_id);
        $this->assertSame($adminOwner->id, $transfer->to_user_id);

        $weapon->refresh()->load('activePostAssignment');
        $this->assertFalse((bool) $weapon->activePostAssignment?->for_maintenance);
    }

    public function test_own_company_responsible_to_central_executes_directly(): void
    {
        [$central, $ownClient, $adminOwner] = $this->centralContext();
        $ownResponsible = User::factory()->create(['role' => 'RESPONSABLE']);
        $ownResponsible->clients()->attach($ownClient->id);
        $central->update(['owner_responsible_user_id' => $ownResponsible->id]);

        $weapon = Weapon::query()->create([
            'internal_code' => 'IC-OWN-M',
            'serial_number' => 'SER-OWN-M',
            'weapon_type' => 'Pistola',
            'caliber' => '9MM',
            'brand' => 'Test',
            'permit_type' => 'porte',
        ]);
        WeaponClientAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'client_id' => $ownClient->id,
            'responsible_user_id' => $ownResponsible->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'assigned_by' => $ownResponsible->id,
        ]);
        $safe = Post::query()->create([
            'client_id' => $ownClient->id,
            'owner_responsible_user_id' => $ownResponsible->id,
            'name' => 'Caja propia',
            'custody_role' => PostCustodyRole::ARMERILLO,
            'address' => 'Calle 1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        WeaponPostAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'post_id' => $safe->id,
            'assigned_by' => $ownResponsible->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'provider_count' => 2,
        ]);

        $this->actingAs($ownResponsible)
            ->post(route('weapons.custody.para_mantenimiento', $weapon), ['post_id' => $central->id])
            ->assertRedirect(route('weapons.show', $weapon));

        $this->assertSame(0, WeaponTransfer::query()->where('weapon_id', $weapon->id)->where('status', WeaponTransfer::STATUS_PENDING)->count());
        $weapon->refresh()->load('activePostAssignment');
        $this->assertTrue($weapon->activePostAssignment?->for_maintenance);
        $this->assertSame($central->id, $weapon->activePostAssignment?->post_id);
        $this->assertSame(2, (int) ProviderStock::query()->where('post_id', $central->id)->sum('quantity'));
    }

    public function test_admin_accepts_pending_central_maintenance(): void
    {
        [$central, $ownClient, $adminOwner] = $this->centralContext();
        [$responsible, $client, $safe, $weapon] = $this->weaponOnPostWithMaterial('SER-MAINT-ACC');

        $this->actingAs($responsible)
            ->post(route('weapons.custody.para_mantenimiento', $weapon), ['post_id' => $central->id])
            ->assertRedirect();

        $transfer = WeaponTransfer::query()->where('weapon_id', $weapon->id)->where('status', WeaponTransfer::STATUS_PENDING)->firstOrFail();

        $this->actingAs($adminOwner)
            ->patch(route('transfers.accept', $transfer))
            ->assertRedirect(route('transfers.index'));

        $transfer->refresh();
        $this->assertSame(WeaponTransfer::STATUS_ACCEPTED, $transfer->status);

        $weapon->refresh()->load(['activePostAssignment', 'activeClientAssignment']);
        $this->assertTrue($weapon->activePostAssignment?->for_maintenance);
        $this->assertSame($central->id, $weapon->activePostAssignment?->post_id);
        $this->assertSame($ownClient->id, $weapon->activeClientAssignment?->client_id);
        $this->assertSame(18, (int) AmmunitionStock::query()->where('post_id', $central->id)->sum('quantity'));
        $this->assertSame(3, (int) ProviderStock::query()->where('post_id', $central->id)->sum('quantity'));
    }

    /**
     * @return array{0: User, 1: Client, 2: Post}
     */
    private function portfolioContext(): array
    {
        $responsible = User::factory()->create(['role' => 'RESPONSABLE']);
        $client = Client::query()->create([
            'name' => 'Cliente Cartera',
            'nit' => '900111222-1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        $responsible->clients()->attach($client->id);
        Installation::mainFor($client);
        $safe = Post::query()->create([
            'client_id' => $client->id,
            'owner_responsible_user_id' => $responsible->id,
            'name' => 'Caja cartera',
            'custody_role' => PostCustodyRole::ARMERILLO,
            'address' => 'Calle 1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);

        return [$responsible, $client, $safe];
    }

    /**
     * @return array{0: Post, 1: Client, 2: User}
     */
    private function centralContext(): array
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $company = CompanySetting::query()->create([
            'legal_name' => 'Seguridad Central',
            'nit' => '900000111-1',
            'address' => 'Calle Central',
            'city' => 'Bogotá D.C.',
            'department' => 'Cundinamarca',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        $own = app(OwnCompanyClientService::class)->sync($company);
        $admin->clients()->attach($own->id);
        $central = app(OwnCompanyClientService::class)->ensureCentralArmerillo($own);
        $central->update([
            'owner_responsible_user_id' => $admin->id,
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);

        return [$central, $own, $admin];
    }

    /**
     * @return array{0: User, 1: Client, 2: Post, 3: Weapon}
     */
    private function weaponOnPostWithMaterial(string $serial = 'SER-MAINT-OK'): array
    {
        [$responsible, $client, $safe] = $this->portfolioContext();

        $weapon = Weapon::query()->create([
            'internal_code' => 'IC-'.$serial,
            'serial_number' => $serial,
            'weapon_type' => 'Pistola',
            'caliber' => '9MM',
            'brand' => 'Test',
            'permit_type' => 'porte',
        ]);
        WeaponClientAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'client_id' => $client->id,
            'responsible_user_id' => $responsible->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'assigned_by' => $responsible->id,
        ]);
        WeaponPostAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'post_id' => $safe->id,
            'assigned_by' => $responsible->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'provider_count' => 3,
        ]);

        $worker = Worker::query()->create([
            'client_id' => $client->id,
            'responsible_user_id' => $responsible->id,
            'name' => 'Juan Prueba',
            'document' => '100'.preg_replace('/\D/', '', $serial).'1',
        ]);
        WeaponWorkerAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'worker_id' => $worker->id,
            'assigned_by' => $responsible->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        $brand = WeaponBrand::query()->firstOrCreate(
            ['name' => 'Aguila', 'kind' => 'ammunition'],
            ['name' => 'Aguila', 'kind' => 'ammunition'],
        );
        $caliber = WeaponCaliber::query()->firstOrCreate(
            ['name' => '9MM', 'kind' => 'ammunition'],
            ['name' => '9MM', 'kind' => 'ammunition'],
        );
        $ammo = app(AmmunitionStockService::class);
        $ammo->receive($safe, $brand->id, $caliber->id, 'L-'.$serial, 20, $responsible);
        $stock = AmmunitionStock::query()->where('post_id', $safe->id)->where('lot', 'L-'.$serial)->firstOrFail();
        $ammo->assignToWeapon($weapon, [['stock_id' => $stock->id, 'quantity' => 18]], $responsible);

        return [$responsible, $client, $safe, $weapon->fresh()];
    }
}
