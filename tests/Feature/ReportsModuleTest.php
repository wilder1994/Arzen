<?php

namespace Tests\Feature;

use App\Models\AmmunitionStock;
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
use App\Models\Worker;
use App\Services\Reports\ResponsibleInventoryService;
use App\Support\PostCustodyRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportsModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_hub_lists_only_the_kept_reports_with_live_indicators(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);

        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Inventario por responsable')
            ->assertSee('Novedades operativas')
            ->assertSee('Custodia y taller')
            ->assertSee('sin destino')
            ->assertDontSee('Armas sin destino')
            ->assertDontSee('Historial por arma')
            ->assertDontSee('Auditoria reciente')
            ->assertDontSee('Alertas documentales');
    }

    public function test_inventory_counts_the_portfolio_and_splits_ammunition_and_providers(): void
    {
        [$responsible, $weapon] = $this->seedPortfolio();

        $report = app(ResponsibleInventoryService::class)->build(User::factory()->create(['role' => 'ADMIN']));
        $row = $report['rows']->first(fn (array $r) => $r['user']?->id === $responsible->id);

        $this->assertNotNull($row);
        $this->assertSame(1, $row['clients']);
        $this->assertSame(1, $row['installations']);
        $this->assertSame(1, $row['workers']);
        $this->assertSame(2, $row['posts']);
        $this->assertSame(1, $row['armerillos']);
        $this->assertSame(1, $row['weapons']);
        $this->assertSame(0, $row['weapons_custody']);
        $this->assertSame(4, $row['providers_post']);
        $this->assertSame(3, $row['providers_weapons']);
        $this->assertSame(2, $row['ammo_post']);
        $this->assertSame(18, $row['ammo_weapons']);
    }

    public function test_unassigned_row_collects_weapons_without_destination(): void
    {
        $this->seedPortfolio();
        Weapon::query()->create([
            'internal_code' => 'IC-FREE', 'serial_number' => 'SER-FREE', 'weapon_type' => 'Pistola',
            'caliber' => '9MM', 'brand' => 'Test', 'permit_type' => 'porte',
        ]);

        $report = app(ResponsibleInventoryService::class)->build(User::factory()->create(['role' => 'ADMIN']));

        $this->assertNotNull($report['unassigned']);
        $this->assertSame(1, $report['unassigned']['weapons']);
        $this->assertSame(2, $report['totals']['weapons']);
    }

    public function test_responsible_only_sees_their_own_row(): void
    {
        [$responsible] = $this->seedPortfolio();
        User::factory()->create(['role' => 'RESPONSABLE', 'name' => 'Otro Responsable']);

        $report = app(ResponsibleInventoryService::class)->build($responsible);

        $this->assertCount(1, $report['rows']);
        $this->assertNull($report['unassigned']);
        $this->assertSame($responsible->id, $report['rows']->first()['user']->id);

        $this->actingAs($responsible)->get(route('reports.inventory'))->assertForbidden();
    }

    public function test_inventory_uses_a_constant_number_of_queries(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $service = app(ResponsibleInventoryService::class);

        DB::enableQueryLog();
        $service->build($admin);
        $baseline = count(DB::getQueryLog());

        $this->seedPortfolio();
        User::factory()->count(3)->create(['role' => 'RESPONSABLE']);

        DB::flushQueryLog();
        $service->build($admin);
        $this->assertSame($baseline, count(DB::getQueryLog()));
    }

    public function test_old_report_urls_redirect_and_audit_lives_in_settings(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $auditor = User::factory()->create(['role' => 'AUDITOR']);
        $responsible = User::factory()->create(['role' => 'RESPONSABLE']);

        $this->actingAs($admin)->get('/reports/assignments')->assertRedirect('/reports/inventory');
        $this->actingAs($admin)->get('/reports/no-destination')->assertRedirect('/reports/inventory');
        $this->actingAs($admin)->get('/reports/audit')->assertRedirect('/ajustes/auditoria');

        $this->actingAs($admin)->get(route('audit.index'))->assertOk()->assertSee('Auditoría');
        $this->actingAs($auditor)->get(route('audit.index'))->assertOk();
        $this->actingAs($responsible)->get(route('audit.index'))->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Weapon}
     */
    private function seedPortfolio(): array
    {
        $responsible = User::factory()->create(['role' => 'RESPONSABLE', 'name' => 'Responsable Uno']);
        $client = Client::query()->create(['name' => 'Cliente Inventario', 'nit' => '900111222-3', 'latitude' => 4.6, 'longitude' => -74.0]);
        $responsible->clients()->attach($client->id);
        Installation::mainFor($client);

        $armerillo = Post::query()->create([
            'client_id' => $client->id,
            'owner_responsible_user_id' => $responsible->id,
            'name' => 'Armerillo Uno',
            'custody_role' => PostCustodyRole::ARMERILLO,
            'address' => 'Calle 1', 'latitude' => 4.6, 'longitude' => -74.0,
        ]);
        $field = Post::query()->create([
            'client_id' => $client->id,
            'name' => 'Puesto Uno',
            'address' => 'Calle 2', 'latitude' => 4.6, 'longitude' => -74.0,
        ]);

        Worker::query()->create(['client_id' => $client->id, 'name' => 'Vigilante Uno']);

        $weapon = Weapon::query()->create([
            'internal_code' => 'IC-INV', 'serial_number' => 'SER-INV', 'weapon_type' => 'Pistola',
            'caliber' => '9MM', 'brand' => 'Test', 'permit_type' => 'porte',
        ]);
        WeaponClientAssignment::query()->create([
            'weapon_id' => $weapon->id, 'client_id' => $client->id, 'responsible_user_id' => $responsible->id,
            'start_at' => now()->toDateString(), 'is_active' => true, 'assigned_by' => $responsible->id,
        ]);
        WeaponPostAssignment::query()->create([
            'weapon_id' => $weapon->id, 'post_id' => $field->id, 'assigned_by' => $responsible->id,
            'start_at' => now()->toDateString(), 'is_active' => true, 'provider_count' => 3,
        ]);

        $brand = WeaponBrand::query()->create(['name' => 'Aguila', 'kind' => 'ammunition']);
        $caliber = WeaponCaliber::query()->create(['name' => '9MM', 'kind' => 'ammunition']);
        AmmunitionStock::query()->create(['post_id' => $armerillo->id, 'brand_id' => $brand->id, 'caliber_id' => $caliber->id, 'lot' => 'L1', 'quantity' => 2]);
        WeaponAmmunitionLine::query()->create([
            'weapon_id' => $weapon->id, 'post_id' => $armerillo->id, 'brand_id' => $brand->id,
            'caliber_id' => $caliber->id, 'lot' => 'L1', 'quantity' => 18, 'is_active' => true,
        ]);

        $weaponBrand = WeaponBrand::query()->create(['name' => 'Glock', 'kind' => 'weapon']);
        ProviderStock::query()->create(['post_id' => $armerillo->id, 'brand_id' => $weaponBrand->id, 'weapon_type' => 'Pistola', 'quantity' => 4]);

        return [$responsible, $weapon];
    }
}
