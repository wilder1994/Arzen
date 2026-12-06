<?php

namespace App\Support;

use App\Models\Weapon;
use App\Models\WeaponPhoto;
use Illuminate\Http\JsonResponse;

class WeaponPhotoSlotPayload
{
    public static function json(array $slot): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'slot' => $slot,
        ]);
    }

    public static function forWeaponPhoto(WeaponPhoto $photo): array
    {
        $photo->loadMissing('file');
        $label = WeaponPhoto::DESCRIPTIONS[$photo->description] ?? $photo->description;
        $version = $photo->file?->updated_at?->timestamp ?? $photo->updated_at?->timestamp ?? time();

        return [
            'id' => $photo->id,
            'type' => 'weapon',
            'description' => $photo->description,
            'label' => $label,
            'url' => route('weapons.photos.show', [$photo->weapon_id, $photo->id]).'?v='.$version,
            'created_at' => $photo->created_at?->format('Y-m-d'),
            'empty' => false,
            'destroy_url' => route('weapons.photos.destroy', [$photo->weapon_id, $photo->id]),
        ];
    }

    public static function emptyWeaponSlot(string $description, string $label): array
    {
        return [
            'id' => null,
            'type' => 'weapon',
            'description' => $description,
            'label' => $label,
            'url' => null,
            'created_at' => null,
            'empty' => true,
            'destroy_url' => null,
        ];
    }

    public static function forPermit(Weapon $weapon): array
    {
        $weapon->loadMissing('permitFile');

        return [
            'id' => null,
            'type' => 'permit',
            'description' => null,
            'label' => __('Permiso (frente)'),
            'url' => $weapon->permitFile
                ? route('weapons.permit', $weapon).'?v='.$weapon->permitFile->updated_at?->timestamp
                : null,
            'created_at' => $weapon->permitFile?->created_at?->format('Y-m-d'),
            'empty' => ! $weapon->permitFile,
            'destroy_url' => null,
        ];
    }
}
