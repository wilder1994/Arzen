<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponTransfer;
use App\Services\Transfers\TransferListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_groups_pending_transfers_and_counts_each_status(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $other = User::factory()->create(['role' => 'ADMIN']);

        $this->makeTransfer($other, $admin, WeaponTransfer::STATUS_PENDING, 'SER-MINE');
        $this->makeTransfer($admin, $other, WeaponTransfer::STATUS_PENDING, 'SER-SENT');
        $this->makeTransfer($admin, $other, WeaponTransfer::STATUS_ACCEPTED, 'SER-DONE');
        $this->makeTransfer($admin, $other, WeaponTransfer::STATUS_CANCELLED, 'SER-GONE');

        $this->actingAs($admin)
            ->get(route('transfers.index'))
            ->assertOk()
            ->assertSee('Esperan tu respuesta')
            ->assertSee('En curso')
            ->assertSee('data-live-region', false)
            ->assertViewHas('transfers', fn (\Illuminate\Pagination\LengthAwarePaginator $page): bool => $page->total() === 2);

        $counts = app(TransferListService::class)->statusCounts($admin, '');
        $this->assertSame(2, $counts[WeaponTransfer::STATUS_PENDING]);
        $this->assertSame(1, $counts[WeaponTransfer::STATUS_ACCEPTED]);
        $this->assertSame(0, $counts[WeaponTransfer::STATUS_REJECTED]);
        $this->assertSame(1, $counts[WeaponTransfer::STATUS_CANCELLED]);
    }

    public function test_index_filters_by_status_and_search(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $other = User::factory()->create(['role' => 'ADMIN']);

        $this->makeTransfer($admin, $other, WeaponTransfer::STATUS_ACCEPTED, 'SER-DONE');
        $this->makeTransfer($admin, $other, WeaponTransfer::STATUS_ACCEPTED, 'SER-OTHER');

        $this->actingAs($admin)
            ->get(route('transfers.index', ['status' => 'accepted', 'q' => 'DONE']))
            ->assertOk()
            ->assertViewHas('transfers', fn (\Illuminate\Pagination\LengthAwarePaginator $page): bool => $page->total() === 1
                && $page->first()->weapon->serial_number === 'SER-DONE');
    }

    public function test_responsible_only_sees_transfers_they_take_part_in(): void
    {
        $sender = User::factory()->create(['role' => 'RESPONSABLE']);
        $receiver = User::factory()->create(['role' => 'RESPONSABLE']);
        $stranger = User::factory()->create(['role' => 'RESPONSABLE']);

        $this->makeTransfer($sender, $receiver, WeaponTransfer::STATUS_PENDING, 'SER-PRIVATE');

        $this->actingAs($stranger)
            ->get(route('transfers.index'))
            ->assertOk()
            ->assertDontSee('SER-PRIVATE');

        $this->actingAs($stranger)
            ->getJson(route('transfers.history'))
            ->assertOk()
            ->assertJsonPath('total', 0);

        $this->actingAs($receiver)
            ->getJson(route('transfers.history'))
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_abilities_follow_role_and_status(): void
    {
        $sender = User::factory()->create(['role' => 'RESPONSABLE']);
        $receiver = User::factory()->create(['role' => 'RESPONSABLE']);
        $transfer = $this->makeTransfer($sender, $receiver, WeaponTransfer::STATUS_PENDING, 'SER-AB');
        $service = app(TransferListService::class);

        $forSender = $service->abilities($sender, [$transfer], true)[$transfer->id];
        $this->assertFalse($forSender['accept']);
        $this->assertTrue($forSender['cancel']);

        $forReceiver = $service->abilities($receiver, [$transfer], true)[$transfer->id];
        $this->assertTrue($forReceiver['accept']);
        $this->assertTrue($forReceiver['cancel']);

        $transfer->update(['status' => WeaponTransfer::STATUS_ACCEPTED]);
        $closed = $service->abilities($receiver, [$transfer->fresh()], true)[$transfer->id];
        $this->assertFalse($closed['accept']);
        $this->assertFalse($closed['cancel']);
    }

    public function test_history_endpoint_paginates_and_filters_by_status(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $other = User::factory()->create(['role' => 'ADMIN']);

        foreach (range(1, 22) as $index) {
            $this->makeTransfer($admin, $other, WeaponTransfer::STATUS_ACCEPTED, 'SER-H'.$index);
        }
        $this->makeTransfer($admin, $other, WeaponTransfer::STATUS_REJECTED, 'SER-REJ');

        $first = $this->actingAs($admin)->getJson(route('transfers.history'))->assertOk();
        $first->assertJsonPath('total', 23)->assertJsonPath('shown', 20)->assertJsonPath('next_page', 2);

        $second = $this->actingAs($admin)->getJson(route('transfers.history', ['page' => 2]))->assertOk();
        $second->assertJsonPath('shown', 23)->assertJsonPath('next_page', null);

        $rejected = $this->actingAs($admin)
            ->getJson(route('transfers.history', ['status' => 'rejected']))
            ->assertOk()
            ->assertJsonPath('total', 1);
        $this->assertStringContainsString('SER-REJ', $rejected->json('html'));
    }

    public function test_history_requires_authentication(): void
    {
        $this->getJson(route('transfers.history'))->assertUnauthorized();
    }

    private function makeTransfer(User $from, User $to, string $status, string $serial): WeaponTransfer
    {
        $weapon = Weapon::query()->create([
            'internal_code' => 'IC-'.$serial,
            'serial_number' => $serial,
            'weapon_type' => 'Pistola',
            'caliber' => '9MM',
            'brand' => 'Test',
            'permit_type' => 'porte',
        ]);

        return WeaponTransfer::query()->create([
            'weapon_id' => $weapon->id,
            'from_user_id' => $from->id,
            'to_user_id' => $to->id,
            'requested_by' => $from->id,
            'status' => $status,
            'requested_at' => now(),
        ]);
    }
}
