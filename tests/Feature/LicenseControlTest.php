<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_license_admin_ui_and_route_are_removed_from_arzen(): void
    {
        $support = User::factory()->support()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        License::firstOrCreateSingleton();

        $this->assertFalse(\Illuminate\Support\Facades\Route::has('license.update'));

        $this->actingAs($admin)
            ->put('/soporte/licencia', [
                'status' => License::STATUS_ACTIVE,
                'white_label_enabled' => '1',
            ])
            ->assertNotFound();

        $this->actingAs($support)
            ->get(route('company.edit'))
            ->assertOk()
            ->assertDontSee('Licencia (solo soporte)', false)
            ->assertDontSee('Guardar licencia', false);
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
