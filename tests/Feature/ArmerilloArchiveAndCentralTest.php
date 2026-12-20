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
use App\Models\WeaponBrand;
use App\Models\WeaponCaliber;
use App\Models\WeaponClientAssignment;
use App\Models\WeaponPostAssignment;
use App\Services\OwnCompanyClientService;
use App\Support\PostCustodyRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArmerilloArchiveAndCentralTest extends TestCase
{
    use RefreshDatabase;

    public function test_archiving_armerillo_with_material_requires_destination_and_moves_stock(): void
    {
        [$admin, $installation, $armerillo, $weapon, $destination] = $this->armerilloWithWeapon(true, true);

        $brand = WeaponBrand::query()->create(['name' => 'Aguila', 'kind' => 'ammunition']);
        $caliber = WeaponCaliber::query()->create(['name' => '9MM', 'kind' => 'ammunition']);
        AmmunitionStock::query()->create([
            'post_id' => $armerillo->id,
            'brand_id' => $brand->id,
            'caliber_id' => $caliber->id,
            'lot' => '',
            'quantity' => 8,
        ]);
        $providerBrand = WeaponBrand::query()->create(['name' => 'Glock', 'kind' => 'weapon']);
        ProviderStock::query()->create([
            'post_id' => $armerillo->id,
            'brand_id' => $providerBrand->id,
            'weapon_type' => 'Pistola',
            'quantity' => 2,
        ]);

        $this->actingAs($admin)
            ->from(route('installations.edit', $installation))
            ->delete(route('posts.destroy', $armerillo), ['return' => 'installation'])
            ->assertSessionHasErrors('destination_post_id');

        $this->assertNull($armerillo->fresh()->archived_at);

        $this->actingAs($admin)
            ->delete(route('posts.destroy', $armerillo), [
                'return' => 'installation',
                'destination_post_id' => $destination->id,
            ])
            ->assertRedirect();

        $this->assertNotNull($armerillo->fresh()->archived_at);
        $this->assertSame($destination->id, $weapon->fresh()->activePostAssignment->post_id);
        $this->assertSame(8, AmmunitionStock::query()->where('post_id', $destination->id)->value('quantity'));
        $this->assertSame(0, (int) AmmunitionStock::query()->where('post_id', $armerillo->id)->value('quantity'));
        $this->assertSame(2, (int) ProviderStock::query()->where('post_id', $destination->id)->sum('quantity'));
        $this->assertSame(0, (int) ProviderStock::query()->where('post_id', $armerillo->id)->sum('quantity'));
    }

    public function test_empty_armerillo_can_be_archived(): void
    {
        [$admin, $installation, $armerillo] = $this->armerilloWithWeapon(false);

        $this->actingAs($admin)
            ->delete(route('posts.destroy', $armerillo), ['return' => 'installation'])
            ->assertRedirect(route('installations.edit', $installation).'#armerillo-'.$armerillo->id);

        $this->assertNotNull($armerillo->fresh()->archived_at);
    }

    public function test_armerillo_board_shows_provider_stock(): void
    {
        [$admin, $installation, $armerillo] = $this->armerilloWithWeapon(false);
        $providerBrand = WeaponBrand::query()->create(['name' => 'Beretta', 'kind' => 'weapon']);
        ProviderStock::query()->create([
            'post_id' => $armerillo->id,
            'brand_id' => $providerBrand->id,
            'weapon_type' => 'Subametralladora',
            'quantity' => 4,
        ]);

        $this->actingAs($admin)
            ->get(route('installations.edit', $installation))
            ->assertOk()
            ->assertSee('Proveedores')
            ->assertSee('Beretta')
            ->assertSee('Subametralladora')
            ->assertSee('>4<', false);
    }

    public function test_own_company_sync_creates_central_armerillo(): void
    {
        User::factory()->create(['role' => User::ROLE_ADMIN]);
        $company = CompanySetting::query()->create([
            'legal_name' => 'Seguridad Prueba',
            'nit' => '900000000-1',
            'address' => 'Calle 1',
            'city' => 'Bogotá D.C.',
            'department' => 'Cundinamarca',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);

        $client = app(OwnCompanyClientService::class)->sync($company);

        $this->assertTrue($client->is_own_company);
        $central = Post::query()
            ->where('client_id', $client->id)
            ->where('name', OwnCompanyClientService::CENTRAL_ARMERILLO_NAME)
            ->where('custody_role', PostCustodyRole::ARMERILLO)
            ->whereNull('archived_at')
            ->first();

        $this->assertNotNull($central);
        $this->assertSame($client->id, $central->client_id);
    }

    public function test_responsible_can_archive_to_central_when_no_same_client_armerillo(): void
    {
        [$central] = $this->centralArmerillo();
        $responsible = User::factory()->create(['role' => 'RESPONSABLE']);
        $client = Client::query()->create([
            'name' => 'Bavaria',
            'nit' => '900555666-1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        $responsible->clients()->attach($client->id);
        $installation = Installation::mainFor($client);
        $installation->update(['latitude' => 4.65, 'longitude' => -74.08]);

        $armerillo = Post::query()->create([
            'client_id' => $client->id,
            'installation_id' => $installation->id,
            'owner_responsible_user_id' => $responsible->id,
            'custody_role' => PostCustodyRole::ARMERILLO,
            'name' => 'Armerillo Bavaria',
            'address' => 'Calle Bavaria',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);

        $weapon = Weapon::query()->create([
            'internal_code' => 'IC-BAV',
            'serial_number' => 'SER-BAV',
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
            'post_id' => $armerillo->id,
            'assigned_by' => $responsible->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'for_maintenance' => true,
        ]);

        $inventory = app(\App\Services\ArmerilloArchiveGuard::class)->inventory($armerillo, $responsible);
        $destinationIds = collect($inventory['destinations'])->pluck('id')->map(fn ($id) => (int) $id);
        $this->assertTrue($destinationIds->contains((int) $central->id));
        $this->assertFalse($destinationIds->contains((int) $armerillo->id));
        $this->assertSame(1, $inventory['maintenance']);

        $this->actingAs($responsible)
            ->delete(route('posts.destroy', $armerillo), [
                'return' => 'installation',
                'destination_post_id' => $central->id,
            ])
            ->assertRedirect();

        $this->assertNotNull($armerillo->fresh()->archived_at);
        $weapon->refresh()->load(['activePostAssignment', 'activeClientAssignment']);
        $this->assertSame($central->id, $weapon->activePostAssignment?->post_id);
        $this->assertTrue((bool) $weapon->activePostAssignment?->for_maintenance);
        $this->assertSame($central->client_id, $weapon->activeClientAssignment?->client_id);
    }

    public function test_admin_archive_destinations_include_any_active_armerillo(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $clientA = Client::query()->create([
            'name' => 'Cliente A',
            'nit' => '900101101-1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        $clientB = Client::query()->create([
            'name' => 'Cliente B',
            'nit' => '900202202-1',
            'latitude' => 4.7,
            'longitude' => -74.1,
        ]);
        $admin->clients()->attach([$clientA->id, $clientB->id]);
        Installation::mainFor($clientA);
        Installation::mainFor($clientB);

        $source = Post::query()->create([
            'client_id' => $clientA->id,
            'owner_responsible_user_id' => $admin->id,
            'custody_role' => PostCustodyRole::ARMERILLO,
            'name' => 'Caja A',
            'address' => 'Calle A',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        $other = Post::query()->create([
            'client_id' => $clientB->id,
            'owner_responsible_user_id' => $admin->id,
            'custody_role' => PostCustodyRole::ARMERILLO,
            'name' => 'Caja B',
            'address' => 'Calle B',
            'latitude' => 4.7,
            'longitude' => -74.1,
        ]);

        $inventory = app(\App\Services\ArmerilloArchiveGuard::class)->inventory($source, $admin);
        $ids = collect($inventory['destinations'])->pluck('id')->map(fn ($id) => (int) $id);

        $this->assertTrue($ids->contains((int) $other->id));
        $this->assertFalse($ids->contains((int) $source->id));
    }

    /**
     * @return array{0: Post, 1: Client, 2: User}
     */
    private function centralArmerillo(): array
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $company = CompanySetting::query()->create([
            'legal_name' => 'Mi Empresa Archive',
            'nit' => '900000222-1',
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
     * @return array{0: User, 1: \App\Models\Installation, 2: Post, 3?: Weapon, 4?: Post}
     */
    private function armerilloWithWeapon(bool $withWeapon = true, bool $withDestination = false): array
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $client = Client::query()->create([
            'name' => 'Cliente Armerillo',
            'nit' => '900222333-1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        $installation = Installation::mainFor($client);
        $installation->update(['latitude' => 4.65, 'longitude' => -74.08]);
        $admin->clients()->attach($client->id);

        $armerillo = Post::query()->create([
            'client_id' => $client->id,
            'installation_id' => $installation->id,
            'owner_responsible_user_id' => $admin->id,
            'custody_role' => PostCustodyRole::ARMERILLO,
            'name' => 'Caja prueba',
            'address' => 'Calle 1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);

        $destination = null;
        if ($withDestination) {
            $destination = Post::query()->create([
                'client_id' => $client->id,
                'installation_id' => $installation->id,
                'owner_responsible_user_id' => $admin->id,
                'custody_role' => PostCustodyRole::ARMERILLO,
                'name' => 'Caja destino',
                'address' => 'Calle 2',
                'latitude' => 4.66,
                'longitude' => -74.09,
            ]);
        }

        if (! $withWeapon) {
            return $withDestination
                ? [$admin, $installation, $armerillo, null, $destination]
                : [$admin, $installation, $armerillo];
        }

        $weapon = Weapon::query()->create([
            'internal_code' => 'IC-SAFE',
            'serial_number' => 'SER-SAFE',
            'weapon_type' => 'Pistola',
            'caliber' => '9MM',
            'brand' => 'Test',
            'permit_type' => 'porte',
        ]);
        WeaponClientAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'client_id' => $client->id,
            'responsible_user_id' => $admin->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'assigned_by' => $admin->id,
        ]);
        WeaponPostAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'post_id' => $armerillo->id,
            'assigned_by' => $admin->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        return [$admin, $installation, $armerillo, $weapon, $destination];
    }
}
