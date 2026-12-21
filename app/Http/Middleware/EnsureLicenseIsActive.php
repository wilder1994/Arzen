<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\License;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLicenseIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->isSupport()) {
            return $next($request);
        }

        $license = License::current();
        if ($license->isUsable()) {
            return $next($request);
        }

        if ($request->is('/') || $request->routeIs(
            'license.blocked',
            'logout',
            'login',
            'password.*',
            'register',
            'verification.*',
            'company.logo',
            'support.sso',
        )) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $license->blockReason(),
            ], 403);
        }

        return redirect()->route('license.blocked');
    }
}
