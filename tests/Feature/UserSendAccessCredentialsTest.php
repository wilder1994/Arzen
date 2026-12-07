<?php

namespace Tests\Feature;

use App\Mail\UserAccessCredentialsMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserSendAccessCredentialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_user_sends_a_welcome_email_with_access(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'ADMIN']);

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'first_name' => 'Ana',
            'last_name' => 'Ruiz',
            'email' => 'ana@example.com',
            'document_type' => 'CC',
            'document' => '1098000099',
            'role' => 'RESPONSABLE',
            'is_active' => true,
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('status');
        $response->assertSessionHas('generated_temporary_password');

        Mail::assertSent(UserAccessCredentialsMail::class, function (UserAccessCredentialsMail $mail) {
            return $mail->welcome
                && $mail->mustChangePassword
                && $mail->hasTo('ana@example.com')
                && $mail->loginEmail === 'ana@example.com'
                && $mail->loginUrl !== ''
                && $mail->temporaryPassword !== '';
        });
    }

    public function test_admin_can_send_access_credentials_to_active_user(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'ADMIN']);
        $target = User::factory()->create([
            'role' => 'RESPONSABLE',
            'is_active' => true,
            'must_change_password' => false,
            'password' => 'old-password-stable',
        ]);

        $response = $this->actingAs($admin)->post(route('users.send-access-credentials', $target));

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('status');

        Mail::assertSent(UserAccessCredentialsMail::class, function (UserAccessCredentialsMail $mail) use ($target) {
            return $mail->hasTo($target->email);
        });

        $target->refresh();
        $this->assertTrue($target->must_change_password);
        $this->assertFalse(Hash::check('old-password-stable', $target->password));
    }

    public function test_credentials_link_uses_the_address_the_admin_is_browsing(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'ADMIN']);
        $target = User::factory()->create(['is_active' => true]);

        $this->actingAs($admin)
            ->post('http://192.168.1.5/users/'.$target->id.'/send-access-credentials')
            ->assertRedirect();

        Mail::assertSent(UserAccessCredentialsMail::class, fn (UserAccessCredentialsMail $mail) => $mail->loginUrl === 'http://192.168.1.5');
    }

    public function test_field_user_credentials_link_points_to_revista_login_with_window(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'ADMIN']);
        $target = User::factory()->create([
            'account_kind' => User::KIND_FIELD,
            'is_active' => true,
            'field_day_start' => 1,
            'field_day_end' => 10,
            'field_period_months' => 1,
        ]);

        $this->actingAs($admin)
            ->post('http://192.168.1.5/users/'.$target->id.'/send-access-credentials')
            ->assertRedirect();

        Mail::assertSent(UserAccessCredentialsMail::class, fn (UserAccessCredentialsMail $mail) => $mail->loginUrl === 'http://192.168.1.5/revista-armas/ingreso'
            && $mail->accessWindow !== null
            && str_contains($mail->render(), '/revista-armas/ingreso'));
    }

    public function test_inactive_user_cannot_receive_credentials(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'ADMIN']);
        $target = User::factory()->create([
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin)->post(route('users.send-access-credentials', $target));

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_non_admin_cannot_send_credentials(): void
    {
        Mail::fake();

        $responsible = User::factory()->create(['role' => 'RESPONSABLE']);
        $target = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($responsible)->post(route('users.send-access-credentials', $target));

        $response->assertForbidden();

        Mail::assertNothingSent();
    }
}
