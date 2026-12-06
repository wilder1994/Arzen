<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\File;
use App\Models\Weapon;
use App\Models\WeaponPhoto;
use App\Services\WeaponDocumentService;
use App\Support\WeaponPhotoSlotPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class WeaponPhotoController extends Controller
{
    public function show(Weapon $weapon, WeaponPhoto $photo)
    {
        $this->authorize('view', $weapon);

        if ((int) $photo->weapon_id !== (int) $weapon->id) {
            abort(404);
        }

        $file = $photo->file;
        if (! $file || ! Storage::disk($file->disk)->exists($file->path)) {
            abort(404);
        }

        return Storage::disk($file->disk)->response(
            $file->path,
            $file->original_name,
            [
                'Content-Type' => $file->mime_type ?: 'image/jpeg',
                'Cache-Control' => 'private, max-age=3600',
            ],
        );
    }

    public function store(Request $request, Weapon $weapon, WeaponDocumentService $documentService)
    {
        $this->authorize('updatePhotos', $weapon);

        $descriptions = array_keys(WeaponPhoto::DESCRIPTIONS);
        $data = $request->validate([
            'photo' => ['required', 'image', 'max:5120'],
            'description' => ['required', Rule::in($descriptions)],
        ]);

        $file = $data['photo'];
        $path = $file->store('weapons/'.$weapon->id.'/photos', 'public');

        $photo = null;

        try {
            DB::transaction(function () use ($data, $file, $path, $request, $weapon, &$photo) {
                $storedFile = File::create([
                    'disk' => 'public',
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                    'checksum' => hash_file('sha256', $file->getRealPath()),
                    'uploaded_by' => $request->user()?->id,
                ]);

                $existingPhoto = $weapon->photos()->with('file')
                    ->where('description', $data['description'])
                    ->first();

                if ($existingPhoto) {
                    $oldFile = $existingPhoto->file;
                    $existingPhoto->update(['file_id' => $storedFile->id]);

                    if ($oldFile) {
                        Storage::disk($oldFile->disk)->delete($oldFile->path);
                        $oldFile->delete();
                    }

                    $photo = $existingPhoto->fresh();
                    $action = 'update_photo';
                } else {
                    $photo = $weapon->photos()->create([
                        'file_id' => $storedFile->id,
                        'description' => $data['description'],
                    ]);
                    $action = 'upload_photo';
                }

                AuditLog::create([
                    'user_id' => $request->user()?->id,
                    'action' => $action,
                    'auditable_type' => Weapon::class,
                    'auditable_id' => $weapon->id,
                    'before' => null,
                    'after' => [
                        'photo_id' => $photo->id,
                        'file_id' => $storedFile->id,
                        'description' => $photo->description,
                    ],
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        $documentService->syncRenewalDocument($weapon);

        if ($request->expectsJson()) {
            return WeaponPhotoSlotPayload::json(
                WeaponPhotoSlotPayload::forWeaponPhoto($photo->load('file'))
            );
        }

        return redirect()->route('weapons.show', $weapon)->with('status', 'Foto cargada.');
    }

    public function destroy(Request $request, Weapon $weapon, WeaponPhoto $photo, WeaponDocumentService $documentService)
    {
        $this->authorize('updatePhotos', $weapon);

        if ($photo->weapon_id !== $weapon->id) {
            abort(404);
        }

        $description = $photo->description;
        $label = WeaponPhoto::DESCRIPTIONS[$description] ?? $description;

        $file = $photo->file;
        $photo->delete();

        if ($file) {
            Storage::disk($file->disk)->delete($file->path);
            $file->delete();
        }

        $documentService->syncRenewalDocument($weapon);

        if ($request->expectsJson()) {
            return WeaponPhotoSlotPayload::json(
                WeaponPhotoSlotPayload::emptyWeaponSlot($description, $label)
            );
        }

        return redirect()->route('weapons.show', $weapon)->with('status', 'Foto eliminada.');
    }

    public function update(Request $request, Weapon $weapon, WeaponPhoto $photo, WeaponDocumentService $documentService)
    {
        $this->authorize('updatePhotos', $weapon);

        if ($photo->weapon_id !== $weapon->id) {
            abort(404);
        }

        $data = $request->validate([
            'photo' => ['required', 'image', 'max:5120'],
        ]);

        $file = $data['photo'];
        $path = $file->store('weapons/'.$weapon->id.'/photos', 'public');

        try {
            DB::transaction(function () use ($file, $path, $request, $photo) {
                $storedFile = File::create([
                    'disk' => 'public',
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                    'checksum' => hash_file('sha256', $file->getRealPath()),
                    'uploaded_by' => $request->user()?->id,
                ]);

                $oldFile = $photo->file;
                $photo->update([
                    'file_id' => $storedFile->id,
                ]);

                if ($oldFile) {
                    Storage::disk($oldFile->disk)->delete($oldFile->path);
                    $oldFile->delete();
                }

                AuditLog::create([
                    'user_id' => $request->user()?->id,
                    'action' => 'update_photo',
                    'auditable_type' => Weapon::class,
                    'auditable_id' => $photo->weapon_id,
                    'before' => null,
                    'after' => [
                        'photo_id' => $photo->id,
                        'file_id' => $storedFile->id,
                        'description' => $photo->description,
                    ],
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        $documentService->syncRenewalDocument($weapon);

        return WeaponPhotoSlotPayload::json(
            WeaponPhotoSlotPayload::forWeaponPhoto($photo->fresh()->load('file'))
        );
    }
}
