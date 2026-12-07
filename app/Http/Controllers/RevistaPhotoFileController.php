<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponPhoto;
use App\Models\WeaponPhotoStaging;
use App\Services\Media\PrivateImageResponder;
use App\Services\RevistaArmasScopeService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Imágenes de Revista armas servidas solo con autorización (personal con alcance sobre el arma
 * o el propio usuario de campo). Nunca se publica una URL directa del disco.
 */
class RevistaPhotoFileController extends Controller
{
    public function __construct(
        private readonly PrivateImageResponder $images,
        private readonly RevistaArmasScopeService $scopeService,
    ) {
        $this->middleware('revista.guest')->only('guestStaging');
        $this->middleware(['auth', 'revista.staff'])->only(['official', 'staging']);
    }

    public function official(Request $request, Weapon $weapon, WeaponPhoto $photo): StreamedResponse
    {
        abort_unless((int) $photo->weapon_id === (int) $weapon->id, 404);
        abort_unless($this->scopeService->canStaffManageWeapon($request->user(), $weapon), 403);

        return $this->images->respond($photo->file);
    }

    public function staging(Request $request, Weapon $weapon, WeaponPhotoStaging $staging): StreamedResponse
    {
        abort_unless((int) $staging->weapon_id === (int) $weapon->id, 404);
        abort_unless($this->scopeService->canStaffManageWeapon($request->user(), $weapon), 403);

        return $this->images->respond($staging->file, noStore: true);
    }

    public function guestStaging(Request $request, Weapon $weapon, WeaponPhotoStaging $staging): StreamedResponse
    {
        /** @var User $fieldUser */
        $fieldUser = $request->attributes->get('revista_field_user');

        abort_unless(
            (int) $staging->weapon_id === (int) $weapon->id && (int) $staging->user_id === (int) $fieldUser->id,
            404
        );

        return $this->images->respond($staging->file, noStore: true);
    }
}
