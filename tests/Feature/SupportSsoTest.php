<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportSsoTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_token_logs_in_support_session_without_password(): void
    {
        License::firstOrCreateSingleton();
        $token = $this->issueToken();

        $this->get('/soporte/acceso/'.$token)
            ->assertRedirect();

        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()?->isSupport());
        $this->assertTrue((bool) session('wcodex_support'));
        $this->assertSame('http://wcodex.test/index.php?p=soporte&tenant=arzen', session('wcodex_return_url'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Volver a WCodex', false);
    }

    public function test_token_cannot_be_reused(): void
    {
        License::firstOrCreateSingleton();
        $token = $this->issueToken();

        $this->get('/soporte/acceso/'.$token)->assertRedirect();
        auth()->logout();

        $this->get('/soporte/acceso/'.$token)->assertForbidden();
        $this->assertGuest();
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->get('/soporte/acceso/token-invalido')->assertForbidden();
        $this->assertGuest();
    }

    private function issueToken(): string
    {
        $now = time();
        $claims = [
            'iss' => 'wcodex',
            'aud' => 'arzen',
            'tenant' => 'arzen',
            'host' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost',
            'staff_id' => 1,
            'staff_email' => 'admin@wcodex.test',
            'staff_name' => 'Superadmin',
            'return_url' => 'http://wcodex.test/index.php?p=soporte&tenant=arzen',
            'iat' => $now,
            'exp' => $now + 90,
            'jti' => bin2hex(random_bytes(16)),
        ];
        $payload = rtrim(strtr(base64_encode((string) json_encode($claims, JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
        $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $payload, (string) config('wcodex.sso_secret'), true)), '+/', '-_'), '=');

        return $payload.'.'.$signature;
    }
}
