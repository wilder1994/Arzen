<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\SupportSsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class SupportSsoController extends Controller
{
    public function __invoke(Request $request, string $token, SupportSsoService $sso): RedirectResponse
    {
        try {
            $claims = $sso->consume($token, $request->getHost());
        } catch (Throwable) {
            abort(403, 'No se pudo abrir la sesión de soporte.');
        }

        $actor = $sso->actor();
        Auth::login($actor, false);
        $request->session()->regenerate();
        $request->session()->put('wcodex_support', true);
        $request->session()->put('wcodex_staff_email', (string) ($claims['staff_email'] ?? ''));
        $request->session()->put(
            'wcodex_return_url',
            (string) ($claims['return_url'] ?: config('wcodex.panel_url'))
        );

        AuditLog::create([
            'user_id' => $actor->id,
            'action' => 'wcodex_support_entered',
            'auditable_type' => User::class,
            'auditable_id' => $actor->id,
            'before' => null,
            'after' => [
                'staff_email' => (string) ($claims['staff_email'] ?? ''),
                'tenant' => (string) ($claims['tenant'] ?? ''),
            ],
        ]);

        return redirect()->to(RouteServiceProvider::homeFor($actor));
    }
}
