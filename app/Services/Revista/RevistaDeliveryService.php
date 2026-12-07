<?php

declare(strict_types=1);

namespace App\Services\Revista;

use App\Models\File;
use App\Models\RevistaDelivery;
use App\Models\User;
use App\Services\RevistaArmasScopeService;
use App\Support\FieldAccessSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Revista recibida (PDF firmado) por periodo del programador. Es independiente de las fotos: subir el PDF
 * nunca marca la impronta de las armas.
 */
final class RevistaDeliveryService
{
    public function __construct(private readonly RevistaArmasScopeService $scopeService)
    {
    }

    public function store(User $uploader, User $fieldUser, string $period, UploadedFile $pdf): RevistaDelivery
    {
        $path = $pdf->storeAs(
            'revista/entregas/'.$period,
            $fieldUser->id.'_'.uniqid('', true).'.pdf',
            'local'
        );

        try {
            return DB::transaction(function () use ($uploader, $fieldUser, $period, $pdf, $path): RevistaDelivery {
                $previous = RevistaDelivery::query()
                    ->with('file')
                    ->where('field_user_id', $fieldUser->id)
                    ->where('period', $period)
                    ->first();

                $file = File::create([
                    'disk' => 'local',
                    'path' => $path,
                    'original_name' => $pdf->getClientOriginalName(),
                    'mime_type' => 'application/pdf',
                    'size' => $pdf->getSize(),
                    'checksum' => hash_file('sha256', $pdf->getRealPath()),
                    'uploaded_by' => $uploader->id,
                ]);

                $delivery = RevistaDelivery::updateOrCreate(
                    ['field_user_id' => $fieldUser->id, 'period' => $period],
                    ['file_id' => $file->id, 'uploaded_by' => $uploader->id, 'delivered_at' => now()],
                );

                if ($previous?->file && $previous->file->id !== $file->id) {
                    Storage::disk($previous->file->disk)->delete($previous->file->path);
                    $previous->file->delete();
                }

                return $delivery;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }
    }

    public function remove(RevistaDelivery $delivery): void
    {
        $file = $delivery->file;
        $delivery->delete();

        if ($file) {
            Storage::disk($file->disk)->delete($file->path);
            $file->delete();
        }
    }

    /**
     * Lista de chequeo del periodo: usuarios de campo del alcance del staff y si ya entregaron.
     *
     * @return Collection<int, array{user: User, due: bool, weapons: int, delivery: ?RevistaDelivery, schedule: string}>
     */
    public function checklist(User $staff, string $period): Collection
    {
        $month = CarbonImmutable::createFromFormat('Y-m-d', $period.'-01')->startOfDay();
        $users = $this->scopeService->fieldUsersQueryForStaff($staff)->withCount('fieldWeapons')->get();

        $deliveries = RevistaDelivery::query()
            ->with(['file', 'uploader:id,name'])
            ->where('period', $period)
            ->whereIn('field_user_id', $users->pluck('id'))
            ->get()
            ->keyBy('field_user_id');

        return $users
            ->map(fn (User $user) => [
                'user' => $user,
                'due' => FieldAccessSchedule::monthIsDue($user, $month),
                'weapons' => (int) $user->field_weapons_count,
                'delivery' => $deliveries->get($user->id),
                'schedule' => FieldAccessSchedule::describe($user),
            ])
            ->sortBy([
                fn (array $a, array $b) => ($b['due'] <=> $a['due']),
                fn (array $a, array $b) => ($a['delivery'] !== null) <=> ($b['delivery'] !== null),
                fn (array $a, array $b) => strcasecmp($a['user']->name, $b['user']->name),
            ])
            ->values();
    }

    /**
     * @return array<string, string> periodo => etiqueta, del más reciente al más antiguo
     */
    public function periodOptions(int $months = 12): array
    {
        $options = [];
        $cursor = CarbonImmutable::now()->startOfMonth();

        for ($index = 0; $index < $months; $index++) {
            $month = $cursor->subMonthsNoOverflow($index);
            $options[$month->format('Y-m')] = ucfirst($month->locale('es')->translatedFormat('F Y'));
        }

        return $options;
    }
}
