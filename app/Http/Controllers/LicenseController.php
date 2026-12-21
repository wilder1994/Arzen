<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\License;

class LicenseController extends Controller
{
    public function blocked()
    {
        $license = License::current();
        if ($license->isUsable() || request()->user()?->isSupport()) {
            return redirect()->route('dashboard');
        }

        return view('license.blocked', [
            'license' => $license,
            'reason' => $license->blockReason(),
        ]);
    }

}
