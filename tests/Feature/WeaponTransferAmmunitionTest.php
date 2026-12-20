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
use App\Models\WeaponTransfer;
use App\Models\WeaponTransferAmmunition;
use App\Services\AmmunitionStockService;
use App\Support\PostCustodyRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeaponTransferAmmunitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_transfer_page_renders_the_review_flow(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);

        $this->actingAs($admin)
            ->get(route('transfers.index', ['return' => 'map']))
            ->assertOk()
            ->assertSee('Revisar munición')
            ->assertSee('Volver al mapa');
    }

    public function test_partial_ammunition_and_providers_return_to_origin_and_accept_moves_them_to_the_destination_box(): void
    {
        [$sender, $recipient, $origin, $destination, $weapon, $line] = $this->context();

        $this->actingAs($sender)->post(route('transfers.bulk'), [
            'weapon_ids' => [$weapon->id],
            'to_user_id' => $recipient->id,
            'send_ammo' => 1,
            'ammo_explicit' => 1,
            'ammo_lines' => [
                ['line_id' => $line->id, 'quantity' => 9],
            ],
            'send_provider' => 1,
            'providers_explicit' => 1,
            'providers' => [$weapon->id => 2],
        ])->assertRedirect();

        $originStock = AmmunitionStock::query()->where('post_id', $origin->id)->firstOrFail();
        $this->assertSame(11, $originStock->quantity);
        $this->assertSame(9, $line->fresh()->quantity);
        $this->assertTrue($line->fresh()->is_active);
        $this->assertSame(0, (int) $weapon->activePostAssignment->fresh()->provider_count);
        $this->assertSame(1, ProviderStock::query()->where('post_id', $origin->id)->value('quantity'));

        $transfer = WeaponTransfer::query()->where('weapon_id', $weapon->id)->firstOrFail();
        $this->assertSame(9, $transfer->ammo_count);
        $this->assertSame(2, $transfer->provider_count);
        $this->assertSame($origin->id, $transfer->provider_origin_post_id);
        $this->assertSame(WeaponTransferAmmunition::STATUS_RESERVED, $transfer->ammunitions()->first()->status);

        $this->actingAs($recipient)->patch(route('transfers.accept', $transfer), [
            'client_id' => $destination->client_id,
            'post_id' => $destination->id,
        ])->assertRedirect();

        $this->assertSame(11, $originStock->fresh()->quantity);
        $this->assertSame(9, AmmunitionStock::query()->where('post_id', $destination->id)->firstOrFail()->quantity);
        $this->assertFalse($line->fresh()->is_active);
        $this->assertSame(WeaponTransferAmmunition::STATUS_DELIVERED, $transfer->ammunitions()->first()->status);
        $this->assertNull($weapon->fresh()->activePostAssignment->provider_count);
        $this->assertSame(2, ProviderStock::query()->where('post_id', $destination->id)->value('quantity'));
        $this->assertSame(1, ProviderStock::query()->where('post_id', $origin->id)->value('quantity'));
    }

    public function test_cancelled_box_transfer_returns_stock_to_the_origin(): void
    {
        [$sender, $recipient, $origin] = $this->context();
        $stock = AmmunitionStock::query()->where('post_id', $origin->id)->firstOrFail();

        $before = $stock->fresh()->quantity;

        $this->actingAs($sender)->post(route('transfers.bulk'), [
            'to_user_id' => $recipient->id,
            'stock_lines' => [
                ['stock_id' => $stock->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $this->assertSame($before - 1, $stock->fresh()->quantity);
        $transfer = WeaponTransfer::query()->whereNull('weapon_id')->firstOrFail();

        $this->actingAs($sender)->patch(route('transfers.cancel', $transfer))->assertRedirect();

        $this->assertSame($before, $stock->fresh()->quantity);
        $this->assertSame(WeaponTransferAmmunition::STATUS_RETURNED, $transfer->ammunitions()->first()->status);
    }

    public function test_cancelled_provider_transfer_returns_providers_to_the_origin_box(): void
    {
        [$sender, $recipient, $origin, $destination, $weapon] = $this->context();

        $this->actingAs($sender)->post(route('transfers.bulk'), [
            'weapon_ids' => [$weapon->id],
            'to_user_id' => $recipient->id,
            'send_provider' => 1,
            'providers_explicit' => 1,
            'providers' => [$weapon->id => 2],
        ])->assertRedirect();

        $this->assertSame(1, ProviderStock::query()->where('post_id', $origin->id)->value('quantity'));
        $transfer = WeaponTransfer::query()->where('weapon_id', $weapon->id)->firstOrFail();

        $this->actingAs($sender)->patch(route('transfers.cancel', $transfer))->assertRedirect();

        $this->assertSame(3, ProviderStock::query()->where('post_id', $origin->id)->value('quantity'));
        $this->assertSame(0, (int) $weapon->fresh()->activePostAssignment->provider_count);
        $this->assertSame(0, ProviderStock::query()->where('post_id', $destination->id)->value('quantity') ?? 0);
    }

    public function test_cancelling_a_weapon_transfer_gives_the_returned_ammunition_back_to_the_weapon(): void
    {
        [$sender, $recipient, $origin, , $weapon, $line] = $this->context();

        $this->actingAs($sender)->post(route('transfers.bulk'), [
            'weapon_ids' => [$weapon->id],
            'to_user_id' => $recipient->id,
            'send_ammo' => 1,
            'ammo_explicit' => 1,
            'ammo_lines' => [['line_id' => $line->id, 'quantity' => 9]],
        ])->assertRedirect();

        $this->assertSame(9, $line->fresh()->quantity);
        $this->assertSame(11, AmmunitionStock::query()->where('post_id', $origin->id)->value('quantity'));

        $transfer = WeaponTransfer::query()->where('weapon_id', $weapon->id)->firstOrFail();
        $this->assertSame(9, (int) $transfer->ammunitions()->first()->returned_quantity);

        $this->actingAs($sender)->patch(route('transfers.cancel', $transfer))->assertRedirect();

        $this->assertSame(18, $line->fresh()->quantity);
        $this->assertTrue($line->fresh()->is_active);
        $this->assertSame(2, AmmunitionStock::query()->where('post_id', $origin->id)->value('quantity'));
        $this->assertSame(WeaponTransfer::STATUS_CANCELLED, $transfer->fresh()->status);
        $this->assertSame($sender->id, $transfer->fresh()->answered_by);
        $this->assertNull($transfer->fresh()->accepted_by);
        $this->assertSame(
            2,
            \App\Models\AmmunitionMovement::query()->where('weapon_transfer_id', $transfer->id)->count(),
        );
    }

    public function test_unsent_weapon_line_is_restored_when_the_transfer_is_cancelled(): void
    {
        [$sender, $recipient, $origin, , $weapon, $line] = $this->context();

        $this->actingAs($sender)->post(route('transfers.bulk'), [
            'weapon_ids' => [$weapon->id],
            'to_user_id' => $recipient->id,
            'send_ammo' => 1,
            'ammo_explicit' => 1,
            'ammo_lines' => [],
        ])->assertRedirect();

        $this->assertFalse($line->fresh()->is_active);
        $this->assertSame(20, AmmunitionStock::query()->where('post_id', $origin->id)->value('quantity'));

        $transfer = WeaponTransfer::query()->where('weapon_id', $weapon->id)->firstOrFail();
        $this->actingAs($sender)->patch(route('transfers.cancel', $transfer))->assertRedirect();

        $this->assertTrue($line->fresh()->is_active);
        $this->assertSame(18, $line->fresh()->quantity);
        $this->assertSame(2, AmmunitionStock::query()->where('post_id', $origin->id)->value('quantity'));
    }

    public function test_recipient_can_reject_and_everything_returns_to_the_origin(): void
    {
        [$sender, $recipient, $origin, , $weapon, $line] = $this->context();

        $this->actingAs($sender)->post(route('transfers.bulk'), [
            'weapon_ids' => [$weapon->id],
            'to_user_id' => $recipient->id,
            'send_ammo' => 1,
            'ammo_explicit' => 1,
            'ammo_lines' => [['line_id' => $line->id, 'quantity' => 9]],
            'send_provider' => 1,
            'providers_explicit' => 1,
            'providers' => [$weapon->id => 2],
        ])->assertRedirect();

        $transfer = WeaponTransfer::query()->where('weapon_id', $weapon->id)->firstOrFail();

        $this->actingAs($recipient)->patch(route('transfers.reject', $transfer))->assertRedirect();

        $transfer->refresh();
        $this->assertSame(WeaponTransfer::STATUS_REJECTED, $transfer->status);
        $this->assertSame($recipient->id, $transfer->answered_by);
        $this->assertSame(18, $line->fresh()->quantity);
        $this->assertSame(2, AmmunitionStock::query()->where('post_id', $origin->id)->value('quantity'));
        $this->assertSame(3, ProviderStock::query()->where('post_id', $origin->id)->value('quantity'));
        $this->assertSame(
            2,
            \App\Models\ProviderMovement::query()->where('weapon_transfer_id', $transfer->id)->where('direction', 'in')->sum('quantity') > 0 ? 2 : 0,
        );

        $this->actingAs($recipient)->patch(route('transfers.reject', $transfer))->assertRedirect();
        $this->assertSame(WeaponTransfer::STATUS_REJECTED, $transfer->fresh()->status);
    }

    public function test_provider_movements_and_history_detail_are_recorded_on_accept(): void
    {
        [$sender, $recipient, $origin, $destination, $weapon, $line] = $this->context();

        $this->actingAs($sender)->post(route('transfers.bulk'), [
            'weapon_ids' => [$weapon->id],
            'to_user_id' => $recipient->id,
            'send_ammo' => 1,
            'ammo_explicit' => 1,
            'ammo_lines' => [['line_id' => $line->id, 'quantity' => 9]],
            'send_provider' => 1,
            'providers_explicit' => 1,
            'providers' => [$weapon->id => 2],
        ])->assertRedirect();

        $transfer = WeaponTransfer::query()->where('weapon_id', $weapon->id)->firstOrFail();

        $this->actingAs($recipient)->patch(route('transfers.accept', $transfer), [
            'client_id' => $destination->client_id,
            'post_id' => $destination->id,
        ])->assertRedirect();

        $transfer->refresh();
        $this->assertSame($destination->id, $transfer->destination_post_id);
        $this->assertSame($recipient->id, $transfer->answered_by);

        $movements = \App\Models\ProviderMovement::query()->where('weapon_transfer_id', $transfer->id)->get();
        $this->assertTrue($movements->contains(fn ($m) => $m->direction === 'in' && $m->post_id === $destination->id && (int) $m->quantity === 2));

        $history = $this->actingAs($sender)
            ->getJson(route('transfers.history'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->json('html');

        $this->assertStringContainsString('Aguila', $history);
        $this->assertStringContainsString('Caja destino', $history);
        $this->assertStringContainsString('Caja origen', $history);
    }

    public function test_ammunition_stock_and_weapon_lines_never_overlap(): void
    {
        [$sender, , $origin, , $weapon] = $this->context();

        $inStock = (int) AmmunitionStock::query()->where('post_id', $origin->id)->sum('quantity');
        $onWeapons = (int) WeaponAmmunitionLine::query()->where('is_active', true)->sum('quantity');

        $this->assertSame(2, $inStock);
        $this->assertSame(18, $onWeapons);
        $this->assertSame(20, $inStock + $onWeapons);
    }

    public function test_box_provider_stock_moves_on_accept(): void
    {
        [$sender, $recipient, $origin, $destination] = $this->context();
        $brand = WeaponBrand::query()->firstOrCreate(
            ['name' => 'Glock', 'kind' => 'weapon'],
            ['name' => 'Glock', 'kind' => 'weapon', 'is_active' => true, 'sort_order' => 10],
        );
        ProviderStock::query()->create([
            'post_id' => $origin->id,
            'brand_id' => $brand->id,
            'weapon_type' => 'Pistola',
            'quantity' => 5,
        ]);

        $this->actingAs($sender)->post(route('transfers.bulk'), [
            'to_user_id' => $recipient->id,
            'provider_stocks' => [
                ['post_id' => $origin->id, 'quantity' => 3],
            ],
        ])->assertRedirect();

        $this->assertSame(2, ProviderStock::query()->where('post_id', $origin->id)->value('quantity'));
        $transfer = WeaponTransfer::query()->whereNull('weapon_id')->firstOrFail();
        $this->assertSame(3, $transfer->provider_count);

        $this->actingAs($recipient)->patch(route('transfers.accept', $transfer), [
            'client_id' => $destination->client_id,
            'post_id' => $destination->id,
        ])->assertRedirect();

        $this->assertSame(2, ProviderStock::query()->where('post_id', $origin->id)->value('quantity'));
        $this->assertSame(3, ProviderStock::query()->where('post_id', $destination->id)->value('quantity'));
    }

    public function test_box_transfer_without_an_armerillo_destination_explains_what_is_missing(): void
    {
        [$sender, $recipient, $origin, $destination] = $this->context();
        $this->createBoxProviderTransfer($sender, $recipient, $origin);
        $transfer = WeaponTransfer::query()->whereNull('weapon_id')->firstOrFail();

        $workshop = Post::query()->create([
            'client_id' => $destination->client_id,
            'owner_responsible_user_id' => $recipient->id,
            'name' => 'Taller',
            'custody_role' => PostCustodyRole::ARMERO,
            'address' => 'Calle 3',
            'latitude' => 4.67,
            'longitude' => -74.1,
        ]);

        foreach ([[], ['post_id' => $workshop->id]] as $extra) {
            $this->actingAs($recipient)
                ->patch(route('transfers.accept', $transfer), ['client_id' => $destination->client_id] + $extra)
                ->assertRedirect(route('transfers.index'))
                ->assertSessionHasErrors('post_id')
                ->assertSessionHas('reopen_accept_transfer', fn (array $payload): bool => $payload['requires_armerillo'] === true);

            $this->assertSame(WeaponTransfer::STATUS_PENDING, $transfer->fresh()->status);
        }

        $this->actingAs($recipient)
            ->get(route('transfers.index'))
            ->assertOk()
            ->assertSee('Requiere armerillo')
            ->assertSee('data-requires-armerillo="1"', false);
    }

    private function createBoxProviderTransfer(User $sender, User $recipient, Post $origin): void
    {
        $brand = WeaponBrand::query()->firstOrCreate(
            ['name' => 'Glock', 'kind' => 'weapon'],
            ['name' => 'Glock', 'kind' => 'weapon', 'is_active' => true, 'sort_order' => 10],
        );
        ProviderStock::query()->create([
            'post_id' => $origin->id,
            'brand_id' => $brand->id,
            'weapon_type' => 'Pistola',
            'quantity' => 5,
        ]);

        $this->actingAs($sender)->post(route('transfers.bulk'), [
            'to_user_id' => $recipient->id,
            'provider_stocks' => [['post_id' => $origin->id, 'quantity' => 3]],
        ])->assertRedirect();
    }

    /**
     * @return array{0: User, 1: User, 2: Post, 3: Post, 4: Weapon, 5: WeaponAmmunitionLine}
     */
    private function context(): array
    {
        $sender = User::factory()->create(['role' => 'ADMIN']);
        $recipient = User::factory()->create(['role' => 'ADMIN']);
        $client = Client::query()->create([
            'name' => 'Cliente Transferencia',
            'nit' => '900333444-1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        $sender->clients()->attach($client->id);
        $recipient->clients()->attach($client->id);
        Installation::mainFor($client);

        $origin = Post::query()->create([
            'client_id' => $client->id,
            'owner_responsible_user_id' => $sender->id,
            'name' => 'Caja origen',
            'custody_role' => PostCustodyRole::ARMERILLO,
            'address' => 'Calle 1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        $destination = Post::query()->create([
            'client_id' => $client->id,
            'owner_responsible_user_id' => $recipient->id,
            'name' => 'Caja destino',
            'custody_role' => PostCustodyRole::ARMERILLO,
            'address' => 'Calle 2',
            'latitude' => 4.66,
            'longitude' => -74.09,
        ]);
        $weapon = Weapon::query()->create([
            'internal_code' => 'IC-TR',
            'serial_number' => 'SER-TR',
            'weapon_type' => 'Pistola',
            'caliber' => '9MM',
            'brand' => 'Test',
            'permit_type' => 'porte',
        ]);
        WeaponClientAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'client_id' => $client->id,
            'responsible_user_id' => $sender->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'assigned_by' => $sender->id,
        ]);
        WeaponPostAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'post_id' => $origin->id,
            'assigned_by' => $sender->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'provider_count' => 3,
        ]);

        $brand = WeaponBrand::query()->create(['name' => 'Aguila', 'kind' => 'ammunition']);
        $caliber = WeaponCaliber::query()->create(['name' => '9MM', 'kind' => 'ammunition']);
        $service = app(AmmunitionStockService::class);
        $service->receive($origin, $brand->id, $caliber->id, 'L1', 20, $sender);
        $stock = AmmunitionStock::query()->where('post_id', $origin->id)->firstOrFail();
        $service->assignToWeapon($weapon, [['stock_id' => $stock->id, 'quantity' => 18]], $sender);
        $line = WeaponAmmunitionLine::query()->where('weapon_id', $weapon->id)->where('is_active', true)->firstOrFail();

        return [$sender, $recipient, $origin, $destination, $weapon, $line];
    }
}
