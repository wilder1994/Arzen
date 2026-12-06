<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Installation;
use App\Models\Post;
use App\Models\ProviderStock;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponBrand;
use App\Models\WeaponCaliber;
use App\Models\WeaponClientAssignment;
use App\Models\WeaponPostAssignment;
use App\Models\WeaponProviderLine;
use App\Services\AmmunitionStockService;
use App\Services\ProviderStockService;
use App\Support\PostCustodyRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedCatalogAndProviderStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_pages_show_shared_usage_hints(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('catalogs.index', ['tab' => 'marcas']))
            ->assertOk()
            ->assertSee('Las marcas creadas se usarán tanto para pistolas como para proveedores');

        $this->actingAs($admin)
            ->get(route('catalogs.index', ['tab' => 'calibres']))
            ->assertOk()
            ->assertSee('Los calibres creados se usarán tanto para pistolas como para munición');
    }

    public function test_caliber_with_spaces_matches_weapon_caliber_without_spaces(): void
    {
        [$weapon, $user, $safe] = $this->context(caliber: '9MM');
        $brand = WeaponBrand::query()->create(['name' => 'Aguila', 'kind' => 'weapon']);
        $caliber = WeaponCaliber::query()->create(['name' => '9 MM', 'kind' => 'weapon']);
        $ammo = app(AmmunitionStockService::class);
        $ammo->receive($safe, $brand->id, $caliber->id, 'L1', 5, $user);
        $stock = $safe->ammunitionStocks()->firstOrFail();

        $ammo->assignToWeapon($weapon, [['stock_id' => $stock->id, 'quantity' => 2]], $user);

        $this->assertSame(3, (int) $stock->fresh()->quantity);
        $this->assertSame(1, $weapon->ammunitionLines()->where('is_active', true)->count());
    }

    public function test_provider_stock_requires_brand_and_type_and_assigns_from_armerillo(): void
    {
        [$weapon, $user, $safe] = $this->context();
        $brand = WeaponBrand::query()->create(['name' => 'Glock', 'kind' => 'weapon']);

        $this->actingAs($user)
            ->post(route('installations.armerillos.providers.store', [$safe->installation_id, $safe]), [
                'brand_id' => $brand->id,
                'weapon_type' => 'Pistola',
                'quantity' => 4,
            ])
            ->assertRedirect();

        $stock = ProviderStock::query()->where('post_id', $safe->id)->firstOrFail();
        $this->assertSame('Pistola', $stock->weapon_type);
        $this->assertSame(4, (int) $stock->quantity);

        $field = Post::query()->create([
            'client_id' => $safe->client_id,
            'installation_id' => $safe->installation_id,
            'owner_responsible_user_id' => $user->id,
            'name' => 'Puesto campo',
            'address' => 'Calle 2',
            'latitude' => 4.66,
            'longitude' => -74.09,
        ]);

        $this->actingAs($user)
            ->post(route('weapons.internal_assignments.store', $weapon), [
                'post_id' => $field->id,
                'replace' => 1,
                'provider_lines' => [
                    ['stock_id' => $stock->id, 'quantity' => 2],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(2, (int) $stock->fresh()->quantity);
        $this->assertSame(2, (int) WeaponProviderLine::query()->where('weapon_id', $weapon->id)->where('is_active', true)->sum('quantity'));
        $this->assertSame(2, (int) $weapon->fresh()->activePostAssignment?->provider_count);
    }

    public function test_responsible_cannot_manage_providers_outside_portfolio(): void
    {
        [$weapon, $user, $safe] = $this->context();
        $outsider = User::factory()->create(['role' => 'RESPONSABLE']);
        $brand = WeaponBrand::query()->create(['name' => 'Sig', 'kind' => 'weapon']);

        $this->actingAs($outsider)
            ->post(route('installations.armerillos.providers.store', [$safe->installation_id, $safe]), [
                'brand_id' => $brand->id,
                'weapon_type' => 'Pistola',
                'quantity' => 1,
            ])
            ->assertForbidden();
    }

    public function test_provider_movements_are_written_to_installation_history(): void
    {
        [$weapon, $user, $safe] = $this->context();
        $brand = WeaponBrand::query()->create(['name' => 'Beretta', 'kind' => 'weapon']);
        $providers = app(ProviderStockService::class);
        $installationId = (int) $safe->installation_id;

        $providers->receive($safe, $brand->id, 'Pistola', 5, $user);

        $entry = AuditLog::query()
            ->where('auditable_type', Installation::class)
            ->where('auditable_id', $installationId)
            ->where('action', 'installation_post_movement')
            ->latest('id')
            ->first();

        $this->assertNotNull($entry);
        $this->assertSame($user->id, (int) $entry->user_id);
        $this->assertStringContainsString('Entró proveedores', (string) ($entry->after['note'] ?? ''));
        $this->assertStringContainsString('5', (string) ($entry->after['note'] ?? ''));

        $providers->take($safe, $brand->id, 'Pistola', 1, $user);

        $exit = AuditLog::query()
            ->where('auditable_type', Installation::class)
            ->where('auditable_id', $installationId)
            ->where('action', 'installation_post_movement')
            ->latest('id')
            ->first();

        $this->assertNotNull($exit);
        $this->assertStringContainsString('Salió proveedores', (string) ($exit->after['note'] ?? ''));
        $this->assertStringContainsString('1', (string) ($exit->after['note'] ?? ''));

        $stock = ProviderStock::query()->where('post_id', $safe->id)->firstOrFail();
        $providers->assignToWeapon($weapon, [['stock_id' => $stock->id, 'quantity' => 2]], $user);

        $assign = AuditLog::query()
            ->where('auditable_type', Installation::class)
            ->where('auditable_id', $installationId)
            ->where('action', 'installation_post_movement')
            ->latest('id')
            ->first();

        $this->assertNotNull($assign);
        $this->assertStringContainsString('Salió proveedores', (string) ($assign->after['note'] ?? ''));
        $this->assertStringContainsString('2', (string) ($assign->after['note'] ?? ''));

        $other = Post::query()->create([
            'client_id' => $safe->client_id,
            'installation_id' => $safe->installation_id,
            'owner_responsible_user_id' => $user->id,
            'name' => 'Caja destino',
            'custody_role' => PostCustodyRole::ARMERILLO,
            'address' => 'Calle 3',
            'latitude' => 4.66,
            'longitude' => -74.09,
        ]);

        $providers->transferTo($weapon, $other, $user);

        $transfer = AuditLog::query()
            ->where('auditable_type', Installation::class)
            ->where('auditable_id', $installationId)
            ->where('action', 'installation_post_movement')
            ->latest('id')
            ->first();

        $this->assertNotNull($transfer);
        $this->assertStringContainsString('Entró proveedores', (string) ($transfer->after['note'] ?? ''));
        $this->assertStringContainsString('Caja destino', (string) ($transfer->after['note'] ?? ''));
        $this->assertStringContainsString('2', (string) ($transfer->after['note'] ?? ''));
    }

    /**
     * @return array{0: Weapon, 1: User, 2: Post}
     */
    private function context(string $caliber = '9MM'): array
    {
        $user = User::factory()->create(['role' => 'RESPONSABLE']);
        $client = Client::query()->create([
            'name' => 'Cliente Catálogo',
            'nit' => '900444555-1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        $user->clients()->attach($client->id);
        $installation = $client->mainInstallation()->firstOrFail();
        $installation->update(['latitude' => 4.65, 'longitude' => -74.08]);

        $safe = Post::query()->create([
            'client_id' => $client->id,
            'installation_id' => $installation->id,
            'owner_responsible_user_id' => $user->id,
            'name' => 'Caja catálogo',
            'custody_role' => PostCustodyRole::ARMERILLO,
            'address' => 'Calle 1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);

        $weapon = Weapon::query()->create([
            'internal_code' => 'IC-CAT',
            'serial_number' => 'SER-CAT',
            'weapon_type' => 'Pistola',
            'caliber' => $caliber,
            'brand' => 'Test',
            'permit_type' => 'porte',
        ]);
        WeaponClientAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'client_id' => $client->id,
            'responsible_user_id' => $user->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'assigned_by' => $user->id,
        ]);
        WeaponPostAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'post_id' => $safe->id,
            'assigned_by' => $user->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        return [$weapon, $user, $safe];
    }
}
