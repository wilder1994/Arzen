<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserPortraitController extends Controller
{
    public function show(Request $request, User $user): StreamedResponse
    {
        $viewer = $request->user();
        abort_if($user->isSupport() && ! $viewer?->isSupport(), 404);
        abort_unless($viewer && ($viewer->hasFullAccess() || $viewer->is($user)), 403);

        $disk = Storage::disk('public');
        abort_unless($user->photo_path && $disk->exists($user->photo_path), 404);

        return $disk->response(
            $user->photo_path,
            'retrato-'.$user->id.'.'.(pathinfo($user->photo_path, PATHINFO_EXTENSION) ?: 'jpg'),
            [
                'Cache-Control' => 'private, max-age=300',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
    }
}
