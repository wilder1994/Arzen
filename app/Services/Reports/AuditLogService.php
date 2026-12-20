<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Installation;
use App\Models\Post;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponClientAssignment;
use App\Models\WeaponTransfer;
use App\Models\Worker;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;

final class AuditLogService
{
    public const DAY_RANGES = [30, 90];

    /**
     * @return array<string, string>
     */
    public function modules(): array
    {
        return [
            'all' => __('Todos'),
            'clients' => __('Clientes'),
            'weapons' => __('Armas'),
            'ammunition' => __('Munición'),
            'providers' => __('Proveedores'),
            'transfers' => __('Transferencias'),
            'posts' => __('Puestos'),
            'workers' => __('Trabajadores'),
            'users' => __('Usuarios'),
            'portfolios' => __('Asignaciones'),
        ];
    }

    public function normalizeDays(mixed $days): int
    {
        $days = (int) $days;

        return in_array($days, self::DAY_RANGES, true) ? $days : self::DAY_RANGES[0];
    }

    public function normalizeModule(?string $module): string
    {
        return array_key_exists((string) $module, $this->modules()) ? (string) $module : 'all';
    }

    public function paginate(int $days, string $module, int $perPage = 50): LengthAwarePaginator
    {
        $query = AuditLog::query()
            ->with([
                'user:id,name,is_support',
                'auditable' => function (MorphTo $morph): void {
                    $morph->morphWith([
                        WeaponTransfer::class => ['weapon', 'fromUser', 'toUser'],
                        WeaponClientAssignment::class => ['client'],
                    ]);
                },
            ])
            ->where('created_at', '>=', now()->subDays($days));

        $this->hideSupportTraces($query);
        $this->applyModule($query, $module);

        return $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();
    }

    /**
     * @return array{label: string, name: ?string}
     */
    public function entity(AuditLog $log): array
    {
        $labels = [
            WeaponClientAssignment::class => __('audit.entities.weapon_client_assignment'),
            User::class => __('audit.entities.user'),
            Client::class => __('audit.entities.client'),
            Weapon::class => __('audit.entities.weapon'),
            WeaponTransfer::class => __('audit.entities.weapon_transfer'),
            Post::class => __('audit.entities.post'),
            Worker::class => __('audit.entities.worker'),
            Installation::class => __('audit.entities.installation'),
        ];

        $label = $labels[$log->auditable_type] ?? __('Registro');
        $entity = $log->auditable;

        $name = match (true) {
            $entity instanceof User => $entity->directoryDisplayName(),
            $entity instanceof Client, $entity instanceof Post, $entity instanceof Worker, $entity instanceof Installation => $entity->name,
            $entity instanceof Weapon => $entity->internal_code ?: $entity->serial_number ?: __('Arma'),
            $entity instanceof WeaponClientAssignment => $entity->client?->name,
            $entity instanceof WeaponTransfer => $this->transferName($entity),
            default => null,
        };

        return ['label' => $label, 'name' => $name];
    }

    public function actionLabel(AuditLog $log): string
    {
        $known = trans('audit.actions.'.$log->action);
        if (is_string($known) && $known !== 'audit.actions.'.$log->action) {
            return $known;
        }

        return match ($log->action) {
            'installation_post_movement' => __('Movimiento en instalación'),
            default => __('Actividad registrada'),
        };
    }

    public function detail(AuditLog $log): string
    {
        $after = is_array($log->after) ? $log->after : [];
        $before = is_array($log->before) ? $log->before : [];

        if (isset($after['summary']) && is_string($after['summary']) && $after['summary'] !== '') {
            return $after['summary'];
        }

        if (isset($after['note']) && is_string($after['note']) && $after['note'] !== '') {
            return $after['note'];
        }

        $parts = [];

        if (isset($after['observation']) && is_string($after['observation']) && $after['observation'] !== '') {
            $parts[] = __('Motivo: :text', ['text' => $after['observation']]);
        }

        if (isset($after['lot']) && $after['lot'] !== '') {
            $parts[] = __('Lote :lot', ['lot' => $after['lot']]);
        }

        if (isset($after['brand'])) {
            $parts[] = (string) $after['brand'];
        }

        if (isset($after['caliber'])) {
            $parts[] = (string) $after['caliber'];
        }

        if (isset($after['weapon_type'])) {
            $parts[] = (string) $after['weapon_type'];
        }

        if (isset($after['quantity'])) {
            $parts[] = __('Cantidad: :qty', ['qty' => $after['quantity']]);
        }

        if (isset($after['material_disposition'])) {
            $parts[] = $after['material_disposition'] === 'write_off'
                ? __('Material dado de baja')
                : (
                    ! empty($after['destination'])
                        ? __('Material devuelto a :safe', ['safe' => $after['destination']])
                        : __('Material devuelto al armerillo')
                );
        }

        if ($parts !== []) {
            return implode(' · ', $parts);
        }

        if (isset($before['post_id']) || isset($after['post_id']) || isset($before['worker_id']) || isset($after['worker_id'])) {
            return __('Cambio de asignación interna');
        }

        return '—';
    }

    private function transferName(WeaponTransfer $transfer): string
    {
        $code = $transfer->weapon?->internal_code ?: $transfer->weapon?->serial_number ?: __('arma');
        $name = __('Arma').' '.$code;
        if ($transfer->fromUser || $transfer->toUser) {
            $name .= ' ('.($transfer->fromUser?->directoryDisplayName() ?? '-').' → '.($transfer->toUser?->directoryDisplayName() ?? '-').')';
        }

        return $name;
    }

    private function hideSupportTraces(Builder $query): void
    {
        $viewer = auth()->user();
        if ($viewer instanceof User && $viewer->isSupport()) {
            return;
        }

        $supportIds = User::query()->where('is_support', true)->pluck('id');
        if ($supportIds->isEmpty()) {
            return;
        }

        $query->where(function (Builder $builder) use ($supportIds): void {
            $builder->whereNull('user_id')->orWhereNotIn('user_id', $supportIds->all());
        });

        $query->where(function (Builder $builder) use ($supportIds): void {
            $builder->where('auditable_type', '!=', User::class)
                ->orWhereNotIn('auditable_id', $supportIds->all());
        });
    }

    private function applyModule(Builder $query, string $module): void
    {
        $ammoActions = [
            'ammo_added_to_weapon',
            'ammo_returned_from_weapon',
            'ammo_written_off_from_weapon',
            'ammo_lot_changed',
            'weapon_material_disposed',
        ];
        $providerActions = [
            'provider_added_to_weapon',
            'provider_returned_from_weapon',
            'provider_written_off_from_weapon',
            'weapon_material_disposed',
        ];

        $filters = [
            'clients' => ['types' => [Client::class], 'actions' => []],
            'weapons' => ['types' => [Weapon::class, WeaponClientAssignment::class], 'actions' => []],
            'ammunition' => ['types' => [], 'actions' => $ammoActions],
            'providers' => ['types' => [], 'actions' => $providerActions],
            'transfers' => ['types' => [WeaponTransfer::class], 'actions' => []],
            'posts' => ['types' => [Post::class, Installation::class], 'actions' => []],
            'workers' => ['types' => [Worker::class], 'actions' => []],
            'users' => ['types' => [User::class], 'actions' => []],
            'portfolios' => [
                'types' => [User::class],
                'actions' => ['portfolio_updated', 'portfolio_transferred', 'client_responsible_transferred'],
            ],
        ];

        if ($module === 'all' || ! isset($filters[$module])) {
            return;
        }

        $types = $filters[$module]['types'];
        $actions = $filters[$module]['actions'];

        $query->where(function (Builder $builder) use ($types, $actions): void {
            if ($types !== [] && $actions !== []) {
                $builder->whereIn('auditable_type', $types)->orWhereIn('action', $actions);

                return;
            }
            if ($types !== []) {
                $builder->whereIn('auditable_type', $types);
            }
            if ($actions !== []) {
                $builder->whereIn('action', $actions);
            }
        });
    }
}
