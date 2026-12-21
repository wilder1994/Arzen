<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportUserVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_see_support_in_users_index_or_stats(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Visible']);
        $support = User::factory()->support()->create([
            'name' => 'Cuenta Soporte Secreta',
            'email' => 'soporte-oculto@arzen.test',
        ]);

        $response = $this->actingAs($admin)->get(route('users.index'));

        $response->assertOk();
        $response->assertSee('Admin Visible');
        $response->assertDontSee('Cuenta Soporte Secreta');
        $response->assertDontSee('soporte-oculto@arzen.test');
        $this->assertSame(1, $response->viewData('stats')['total']);
        $this->assertTrue(User::query()->directoryVisible()->whereKey($admin->id)->exists());
        $this->assertFalse(User::query()->directoryVisible()->whereKey($support->id)->exists());
    }

    public function test_admin_gets_404_when_editing_support_user(): void
    {
        $admin = User::factory()->admin()->create();
        $support = User::factory()->support()->create();

        $this->actingAs($admin)->get(route('users.edit', $support))->assertNotFound();
        $this->actingAs($admin)->delete(route('users.destroy', $support))->assertNotFound();
        $this->actingAs($admin)->patch(route('users.status', $support), ['is_active' => 0])->assertNotFound();
    }

    public function test_support_user_has_full_module_access(): void
    {
        $support = User::factory()->support()->create();

        $this->assertTrue($support->isSupport());
        $this->assertTrue($support->hasFullAccess());
        $this->assertTrue($support->canManageModule('users'));
        $this->assertTrue($support->canManageModule('weapons'));

        $this->actingAs($support)
            ->get(route('users.index'))
            ->assertOk();
    }

    public function test_support_is_excluded_from_transfer_recipients_and_own_company_fallback(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Operativo']);
        User::factory()->support()->create(['name' => 'Soporte Hidden']);

        $recipients = User::query()
            ->directoryVisible()
            ->whereIn('role', [User::ROLE_RESPONSABLE, User::ROLE_ADMIN])
            ->pluck('name');

        $this->assertTrue($recipients->contains('Admin Operativo'));
        $this->assertFalse($recipients->contains('Soporte Hidden'));

        $firstAdmin = User::query()->operationalAdmins()->orderBy('id')->first();
        $this->assertNotNull($firstAdmin);
        $this->assertFalse($firstAdmin->isSupport());
        $this->assertSame($admin->id, $firstAdmin->id);
    }

    public function test_role_labels_do_not_expose_support(): void
    {
        $labels = User::roleLabels();

        $this->assertSame(__('Administrador'), $labels[User::ROLE_ADMIN]);
        $this->assertArrayNotHasKey('SUPPORT', $labels);
        $this->assertArrayNotHasKey('SUPER', $labels);
    }

    public function test_admin_audit_hides_support_actor_and_support_subject(): void
    {
        $admin = User::factory()->admin()->create();
        $support = User::factory()->support()->create(['name' => 'Cuenta Soporte Secreta']);

        $visible = AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'client_updated',
            'auditable_type' => Client::class,
            'auditable_id' => 1,
            'before' => null,
            'after' => ['name' => 'Cliente Visible'],
        ]);
        AuditLog::query()->create([
            'user_id' => $support->id,
            'action' => 'user_created',
            'auditable_type' => User::class,
            'auditable_id' => $admin->id,
            'before' => null,
            'after' => ['name' => 'Cuenta Soporte Secreta'],
        ]);
        $aboutSupport = AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'user_updated',
            'auditable_type' => User::class,
            'auditable_id' => $support->id,
            'before' => null,
            'after' => ['name' => 'Cuenta Soporte Secreta'],
        ]);

        $adminLogs = $this->actingAs($admin)->get(route('audit.index'))->assertOk()->viewData('logs');
        $this->assertTrue($adminLogs->contains(fn ($log) => $log->id === $visible->id));
        $this->assertFalse($adminLogs->contains(fn ($log) => (int) $log->user_id === $support->id));
        $this->assertFalse($adminLogs->contains(fn ($log) => $log->id === $aboutSupport->id));
        $this->assertFalse($adminLogs->contains(fn ($log) => str_contains((string) ($log->after['name'] ?? ''), 'Cuenta Soporte Secreta')));

        $supportLogs = $this->actingAs($support)->get(route('audit.index'))->assertOk()->viewData('logs');
        $this->assertTrue($supportLogs->contains(fn ($log) => (int) $log->user_id === $support->id));
    }

    public function test_support_command_keeps_a_single_hidden_actor_that_cannot_sign_in(): void
    {
        $this->artisan('arzen:support-user', [
            '--email' => 'soporte@arzen.test',
            '--password' => 'ClaveSoporte1',
            '--name' => 'Maestro Oculto',
        ])->assertSuccessful();

        $this->artisan('arzen:support-user', [
            '--email' => 'otro@arzen.test',
            '--password' => 'ClaveSoporte2',
        ])->assertFailed();

        $this->assertSame(1, User::query()->where('is_support', true)->count());

        $this->post('/login', [
            'email' => 'soporte@arzen.test',
            'password' => 'ClaveSoporte1',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->artisan('arzen:support-user', [
            '--email' => 'soporte-unico@arzen.test',
            '--password' => 'ClaveSoporte3',
            '--force' => true,
        ])->assertSuccessful();

        $this->assertSame(1, User::query()->where('is_support', true)->count());
        $this->assertTrue(User::query()->where('email', 'soporte-unico@arzen.test')->where('is_support', true)->exists());

        $this->post('/login', [
            'email' => 'soporte-unico@arzen.test',
            'password' => 'ClaveSoporte3',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
