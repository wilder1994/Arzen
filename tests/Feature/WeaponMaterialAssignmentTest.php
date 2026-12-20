<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Installation;
use App\Models\Post;
use App\Models\ProviderStock;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponAmmunitionLine;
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

class WeaponMaterialAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_displays_current_ammo_and_providers(): void
    {
        [$weapon, $user, $safe, $field] = $this->context();
        [$ammoLine, $providerLine] = $this->seedMaterial($weapon, $user, $safe);

        $this->actingAs($user)
            ->get(route('weapons.show', $weapon))
            ->assertOk()
            ->assertSee('Munición:')
            ->assertSee((string) $ammoLine->quantity)
            ->assertSee('Proveedores:')
            ->assertSee((string) $providerLine->quantity)
            ->assertSee('Agregar munición')
            ->assertSee('Devolver')
            ->assertSee('Dar de baja')
            ->assertSee('Cambiar lote');
    }

    public function test_batch_return_requires_destination_and_returns_selected_rows(): void
    {
        [$weapon, $user, $safe] = $this->context();
        [$ammoLine, $providerLine] = $this->seedMaterial($weapon, $user, $safe);

        $this->actingAs($user)
            ->post(route('weapons.internal_assignments.material.return', $weapon), [
                'ammo_lines' => [['id' => $ammoLine->id, 'quantity' => 2]],
                'provider_lines' => [['id' => $providerLine->id, 'quantity' => 1]],
            ])
            ->assertSessionHasErrors('destination_post_id');

        $this->actingAs($user)
            ->post(route('weapons.internal_assignments.material.return', $weapon), [
                'ammo_lines' => [['id' => $ammoLine->id, 'quantity' => 2]],
                'provider_lines' => [['id' => $providerLine->id, 'quantity' => 1]],
                'destination_post_id' => $safe->id,
            ])
            ->assertRedirect(route('weapons.show', $weapon));

        $this->assertSame(4, (int) $ammoLine->fresh()->quantity);
        $this->assertSame(1, (int) $providerLine->fresh()->quantity);
        $this->assertTrue(AuditLog::query()->where('action', 'weapon_material_returned')->exists());
    }

    public function test_batch_write_off_selected_rows(): void
    {
        [$weapon, $user, $safe] = $this->context();
        [$ammoLine, $providerLine] = $this->seedMaterial($weapon, $user, $safe);
        $stockBefore = (int) $safe->ammunitionStocks()->sum('quantity');

        $this->actingAs($user)
            ->post(route('weapons.internal_assignments.material.write_off', $weapon), [
                'ammo_lines' => [['id' => $ammoLine->id, 'quantity' => 3]],
                'provider_lines' => [['id' => $providerLine->id, 'quantity' => 2]],
                'observation' => 'Pérdida parcial',
            ])
            ->assertRedirect(route('weapons.show', $weapon));

        $this->assertSame(3, (int) $ammoLine->fresh()->quantity);
        $this->assertFalse((bool) $providerLine->fresh()->is_active);
        $this->assertSame($stockBefore, (int) $safe->ammunitionStocks()->sum('quantity'));
        $this->assertTrue(AuditLog::query()->where('action', 'weapon_material_written_off')->exists());
    }

    public function test_batch_swap_from_stock_and_receive(): void
    {
        [$weapon, $user, $safe] = $this->context();
        [$ammoLine] = $this->seedMaterial($weapon, $user, $safe);
        $brand = WeaponBrand::query()->where('name', 'Glock')->firstOrFail();
        $caliber = WeaponCaliber::query()->where('name', '9MM')->firstOrFail();
        $ammo = app(AmmunitionStockService::class);
        $ammo->receive($safe, $brand->id, $caliber->id, 'LOTE-2', 10, $user);
        $newStock = $safe->ammunitionStocks()->where('lot', 'LOTE-2')->firstOrFail();

        $this->actingAs($user)
            ->post(route('weapons.internal_assignments.material.swap', $weapon), [
                'ammo_lines' => [['id' => $ammoLine->id, 'quantity' => 2]],
                'old_disposition' => 'return',
                'old_destination_post_id' => $safe->id,
                'new_source' => 'from_stock',
                'lines' => [['stock_id' => $newStock->id, 'quantity' => 2]],
            ])
            ->assertRedirect(route('weapons.show', $weapon));

        $this->assertSame(4, (int) $ammoLine->fresh()->quantity);
        $this->assertTrue(
            WeaponAmmunitionLine::query()
                ->where('weapon_id', $weapon->id)
                ->where('is_active', true)
                ->where('lot', 'LOTE-2')
                ->where('quantity', 2)
                ->exists()
        );

        $remaining = WeaponAmmunitionLine::query()
            ->where('weapon_id', $weapon->id)
            ->where('is_active', true)
            ->where('lot', 'LOTE-1')
            ->firstOrFail();

        $this->actingAs($user)
            ->post(route('weapons.internal_assignments.material.swap', $weapon), [
                'ammo_lines' => [['id' => $remaining->id, 'quantity' => 2]],
                'old_disposition' => 'write_off',
                'observation' => 'Cambio por ingreso',
                'new_source' => 'receive',
                'receive' => [
                    'brand_id' => $brand->id,
                    'caliber_id' => $caliber->id,
                    'lot' => 'LOTE-3',
                    'quantity' => 2,
                    'post_id' => $safe->id,
                ],
            ])
            ->assertRedirect(route('weapons.show', $weapon));

        $this->assertTrue(
            WeaponAmmunitionLine::query()
                ->where('weapon_id', $weapon->id)
                ->where('is_active', true)
                ->where('lot', 'LOTE-3')
                ->where('quantity', 2)
                ->exists()
        );
        $this->assertTrue(AuditLog::query()->where('action', 'ammo_lot_changed')->exists());
    }

    public function test_can_add_return_and_write_off_ammo_without_replacing_assignment(): void
    {
        [$weapon, $user, $safe] = $this->context();
        $brand = WeaponBrand::query()->create(['name' => 'Aguila', 'kind' => 'weapon']);
        $caliber = WeaponCaliber::query()->create(['name' => '9MM', 'kind' => 'weapon']);
        $ammo = app(AmmunitionStockService::class);
        $ammo->receive($safe, $brand->id, $caliber->id, 'L-A', 20, $user);
        $stock = $safe->ammunitionStocks()->firstOrFail();

        $this->actingAs($user)
            ->post(route('weapons.internal_assignments.ammo.add', $weapon), [
                'lines' => [['stock_id' => $stock->id, 'quantity' => 8]],
            ])
            ->assertRedirect(route('weapons.show', $weapon));

        $line = WeaponAmmunitionLine::query()->where('weapon_id', $weapon->id)->where('is_active', true)->firstOrFail();
        $this->assertSame(8, (int) $line->quantity);
        $this->assertSame(8, (int) $weapon->fresh()->activePostAssignment?->ammo_count);

        $this->actingAs($user)
            ->post(route('weapons.internal_assignments.ammo.return', [$weapon, $line]), [
                'quantity' => 3,
            ])
            ->assertRedirect();

        $this->assertSame(5, (int) $line->fresh()->quantity);
        $this->assertSame(15, (int) $stock->fresh()->quantity);

        $this->actingAs($user)
            ->post(route('weapons.internal_assignments.ammo.write_off', [$weapon, $line]), [
                'quantity' => 2,
                'observation' => 'Pérdida en servicio',
            ])
            ->assertRedirect();

        $this->assertSame(3, (int) $line->fresh()->quantity);
        $this->assertSame(15, (int) $stock->fresh()->quantity);
        $this->assertTrue(AuditLog::query()->where('action', 'ammo_written_off_from_weapon')->exists());
    }

    public function test_retire_requires_material_disposition_and_can_return_stock(): void
    {
        [$weapon, $user, $safe] = $this->context();
        $this->seedMaterial($weapon, $user, $safe);

        $this->actingAs($user)
            ->patch(route('weapons.internal_assignments.retire', $weapon))
            ->assertSessionHasErrors('material_disposition');

        $this->actingAs($user)
            ->patch(route('weapons.internal_assignments.retire', $weapon), [
                'material_disposition' => 'return',
            ])
            ->assertSessionHasErrors('destination_post_id');

        $this->actingAs($user)
            ->patch(route('weapons.internal_assignments.retire', $weapon), [
                'material_disposition' => 'return',
                'destination_post_id' => $safe->id,
            ])
            ->assertRedirect(route('weapons.show', $weapon));

        $this->assertNull($weapon->fresh()->activePostAssignment);
        $this->assertSame(0, (int) WeaponAmmunitionLine::query()->where('weapon_id', $weapon->id)->where('is_active', true)->sum('quantity'));
        $this->assertSame(0, (int) WeaponProviderLine::query()->where('weapon_id', $weapon->id)->where('is_active', true)->sum('quantity'));
        $this->assertGreaterThan(0, (int) $safe->ammunitionStocks()->sum('quantity'));
        $this->assertGreaterThan(0, (int) ProviderStock::query()->where('post_id', $safe->id)->sum('quantity'));
    }

    public function test_retire_can_write_off_material_with_observation(): void
    {
        [$weapon, $user, $safe] = $this->context();
        $this->seedMaterial($weapon, $user, $safe);
        $stockBefore = (int) $safe->ammunitionStocks()->sum('quantity');

        $this->actingAs($user)
            ->patch(route('weapons.internal_assignments.retire', $weapon), [
                'material_disposition' => 'write_off',
            ])
            ->assertSessionHasErrors('observation');

        $this->actingAs($user)
            ->patch(route('weapons.internal_assignments.retire', $weapon), [
                'material_disposition' => 'write_off',
                'observation' => 'Pérdida en campo',
            ])
            ->assertRedirect(route('weapons.show', $weapon));

        $this->assertNull($weapon->fresh()->activePostAssignment);
        $this->assertSame(0, (int) WeaponAmmunitionLine::query()->where('weapon_id', $weapon->id)->where('is_active', true)->sum('quantity'));
        $this->assertSame(0, (int) WeaponProviderLine::query()->where('weapon_id', $weapon->id)->where('is_active', true)->sum('quantity'));
        $this->assertSame($stockBefore, (int) $safe->ammunitionStocks()->sum('quantity'));
        $this->assertTrue(AuditLog::query()->where('action', 'weapon_material_disposed')->exists());
    }

    public function test_audit_filters_ammunition_and_shows_spanish_detail(): void
    {
        [$weapon, $user, $safe] = $this->context();
        $brand = WeaponBrand::query()->create(['name' => 'CBC', 'kind' => 'weapon']);
        $caliber = WeaponCaliber::query()->create(['name' => '9MM', 'kind' => 'weapon']);
        $ammo = app(AmmunitionStockService::class);
        $ammo->receive($safe, $brand->id, $caliber->id, 'L9', 10, $user);
        $stock = $safe->ammunitionStocks()->firstOrFail();

        $this->actingAs($user)
            ->post(route('weapons.internal_assignments.ammo.add', $weapon), [
                'lines' => [['stock_id' => $stock->id, 'quantity' => 4]],
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('audit.index', ['module' => 'ammunition']))
            ->assertOk()
            ->assertSee('Munición agregada al arma')
            ->assertSee('Se agregaron 4 cartuchos al arma.')
            ->assertDontSee('ammo_added_to_weapon');
    }

    /**
     * @return array{0: Weapon, 1: User, 2: Post, 3: Post}
     */
    private function context(): array
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $client = Client::query()->create([
            'name' => 'Cliente Material',
            'nit' => '900111222-3',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        $installation = Installation::mainFor($client);
        $installation->update(['latitude' => 4.65, 'longitude' => -74.08]);

        $safe = Post::query()->create([
            'client_id' => $client->id,
            'installation_id' => $installation->id,
            'owner_responsible_user_id' => $user->id,
            'name' => 'Armerillo material',
            'custody_role' => PostCustodyRole::ARMERILLO,
            'address' => 'Calle 1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);

        $field = Post::query()->create([
            'client_id' => $client->id,
            'installation_id' => $installation->id,
            'owner_responsible_user_id' => $user->id,
            'name' => 'Puesto campo',
            'address' => 'Calle 2',
            'latitude' => 4.66,
            'longitude' => -74.09,
        ]);

        $weapon = Weapon::query()->create([
            'internal_code' => 'IC-MAT',
            'serial_number' => 'SER-MAT',
            'weapon_type' => 'Pistola',
            'caliber' => '9MM',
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
            'post_id' => $field->id,
            'assigned_by' => $user->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        return [$weapon, $user, $safe, $field];
    }

    /**
     * @return array{0: WeaponAmmunitionLine, 1: WeaponProviderLine}
     */
    private function seedMaterial(Weapon $weapon, User $user, Post $safe): array
    {
        $brand = WeaponBrand::query()->create(['name' => 'Glock', 'kind' => 'weapon']);
        $caliber = WeaponCaliber::query()->create(['name' => '9MM', 'kind' => 'weapon']);
        $ammo = app(AmmunitionStockService::class);
        $providers = app(ProviderStockService::class);

        $ammo->receive($safe, $brand->id, $caliber->id, 'LOTE-1', 12, $user);
        $ammoStock = $safe->ammunitionStocks()->firstOrFail();
        $ammo->addToWeapon($weapon, [['stock_id' => $ammoStock->id, 'quantity' => 6]], $user);

        $providers->receive($safe, $brand->id, 'Pistola', 5, $user);
        $providerStock = ProviderStock::query()->where('post_id', $safe->id)->firstOrFail();
        $providers->addToWeapon($weapon, [['stock_id' => $providerStock->id, 'quantity' => 2]], $user);

        return [
            WeaponAmmunitionLine::query()->where('weapon_id', $weapon->id)->where('is_active', true)->firstOrFail(),
            WeaponProviderLine::query()->where('weapon_id', $weapon->id)->where('is_active', true)->firstOrFail(),
        ];
    }
}
