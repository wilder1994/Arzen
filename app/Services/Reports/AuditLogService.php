<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Models\AuditLog;
use App\Models\Client;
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
                'user:id,name',
                'auditable' => function (MorphTo $morph): void {
                    $morph->morphWith([
                        WeaponTransfer::class => ['weapon', 'fromUser', 'toUser'],
                        WeaponClientAssignment::class => ['client'],
                    ]);
                },
            ])
            ->where('created_at', '>=', now()->subDays($days));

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
        ];

        $label = $labels[$log->auditable_type] ?? class_basename((string) $log->auditable_type);
        $entity = $log->auditable;

        $name = match (true) {
            $entity instanceof User, $entity instanceof Client, $entity instanceof Post, $entity instanceof Worker => $entity->name,
            $entity instanceof Weapon => $entity->internal_code ?? ('#'.$entity->id),
            $entity instanceof WeaponClientAssignment => $entity->client?->name,
            $entity instanceof WeaponTransfer => $this->transferName($entity),
            default => null,
        };

        return ['label' => $label, 'name' => $name];
    }

    private function transferName(WeaponTransfer $transfer): string
    {
        $name = __('Arma').' '.($transfer->weapon?->internal_code ?? ('#'.$transfer->weapon_id));
        if ($transfer->fromUser || $transfer->toUser) {
            $name .= ' ('.($transfer->fromUser?->name ?? '-').' → '.($transfer->toUser?->name ?? '-').')';
        }

        return $name;
    }

    private function applyModule(Builder $query, string $module): void
    {
        $filters = [
            'clients' => ['types' => [Client::class], 'actions' => []],
            'weapons' => ['types' => [Weapon::class, WeaponClientAssignment::class], 'actions' => []],
            'transfers' => ['types' => [WeaponTransfer::class], 'actions' => []],
            'posts' => ['types' => [Post::class], 'actions' => []],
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
            if ($types !== []) {
                $builder->whereIn('auditable_type', $types);
            }
            if ($actions !== []) {
                $builder->orWhereIn('action', $actions);
            }
        });
    }
}
