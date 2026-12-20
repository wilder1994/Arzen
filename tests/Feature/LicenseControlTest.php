<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_support_can_update_license_and_enable_white_label(): void
    {
        $support = User::factory()->support()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        License::firstOrCreateSingleton();

        $this->actingAs($admin)
            ->put(route('license.update'), [
                'status' => License::STATUS_ACTIVE,
                'white_label_enabled' => '1',
            ])
            ->assertForbidden();

        $this->actingAs($support)
            ->put(route('license.update'), [
                'status' => License::STATUS_ACTIVE,
                'white_label_enabled' => '1',
                'company_label' => 'Cliente Demo',
                'notes' => 'Trial convertido',
            ])
            ->assertRedirect(route('company.edit'));

        $license = License::current();
        $this->assertTrue($license->white_label_enabled);
        $this->assertTrue($license->allowsWhiteLabel());
        $this->assertSame('Cliente Demo', $license->company_label);
        $this->assertSame($support->id, $license->updated_by);
    }

    public function test_suspended_license_blocks_regular_users_but_not_support(): void
    {
        $support = User::factory()->support()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        License::firstOrCreateSingleton()->update([
            'status' => License::STATUS_SUSPENDED,
            'white_label_enabled' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('license.blocked'));

        $this->actingAs($support)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_expired_trial_blocks_access(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        License::firstOrCreateSingleton()->update([
            'status' => License::STATUS_TRIAL,
            'trial_ends_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)
            ->get(route('company.edit'))
            ->assertRedirect(route('license.blocked'));
    }
}
