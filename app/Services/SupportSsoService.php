<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class SupportSsoService
{
    /**
     * @return array<string, mixed>
     */
    public function consume(string $token, string $requestHost): array
    {
        $secret = (string) config('wcodex.sso_secret');
        if ($secret === '') {
            throw new RuntimeException('Falta WCODEX_SSO_SECRET.');
        }

        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            throw new RuntimeException('Token de soporte inválido.');
        }

        [$payload, $signature] = $parts;
        $expected = $this->b64url(hash_hmac('sha256', $payload, $secret, true));
        if (! hash_equals($expected, $signature)) {
            throw new RuntimeException('Token de soporte inválido.');
        }

        $claims = json_decode($this->b64urlDecode($payload), true);
        if (! is_array($claims)) {
            throw new RuntimeException('Token de soporte inválido.');
        }

        $now = time();
        if (($claims['iss'] ?? '') !== 'wcodex' || ($claims['aud'] ?? '') !== 'arzen') {
            throw new RuntimeException('Token de soporte inválido.');
        }
        if ((int) ($claims['exp'] ?? 0) < $now || (int) ($claims['iat'] ?? 0) > $now + 30) {
            throw new RuntimeException('El token de soporte expiró.');
        }

        $tokenHost = strtolower((string) ($claims['host'] ?? ''));
        if ($tokenHost === '' || $tokenHost !== strtolower($requestHost)) {
            throw new RuntimeException('El token no corresponde a esta instalación.');
        }

        $jti = (string) ($claims['jti'] ?? '');
        if ($jti === '' || ! Cache::add('wcodex-sso:'.$jti, 1, (int) config('wcodex.token_ttl', 90))) {
            throw new RuntimeException('El token de soporte ya fue usado.');
        }

        return $claims;
    }

    public function actor(): User
    {
        $support = User::query()->where('is_support', true)->orderBy('id')->first();
        if ($support) {
            if (! $support->is_active) {
                $support->forceFill(['is_active' => true])->save();
            }

            return $support->fresh();
        }

        $user = new User;
        $user->forceFill([
            'name' => 'Soporte WCodex',
            'email' => 'soporte-sso@arzen.internal',
            'password' => Hash::make(Str::password(32)),
            'must_change_password' => false,
            'role' => User::ROLE_ADMIN,
            'account_kind' => User::KIND_PLATFORM,
            'is_active' => true,
            'is_support' => true,
            'email_verified_at' => now(),
        ])->save();

        return $user->fresh();
    }

    private function b64url(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private function b64urlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder > 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }
}
