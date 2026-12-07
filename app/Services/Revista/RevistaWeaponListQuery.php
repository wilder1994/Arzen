<?php

declare(strict_types=1);

namespace App\Services\Revista;

use App\Models\User;
use App\Models\WeaponPhotoStaging;
use App\Services\RevistaArmasScopeService;
use App\Support\RevistaWeaponPhotoSlots;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Consulta del listado de Revista armas: búsqueda, estado, usuario de campo e impronta.
 */
final class RevistaWeaponListQuery
{
    public const STATUS_ALL = 'todas';

    public const STATUS_PENDING = 'pendientes';

    public const STATUS_REVIEW = 'revision';

    public const STATUS_DONE = 'al_dia';

    public function __construct(private readonly RevistaArmasScopeService $scopeService)
    {
    }

    /**
     * @return array{q: string, estado: string, usuario: ?int, impronta: string}
     */
    public function filtersFrom(Request $request): array
    {
        $estado = (string) $request->input('estado', self::STATUS_ALL);
        $impronta = (string) $request->input('impronta', '');
        $usuario = (int) $request->input('usuario', 0);

        return [
            'q' => trim((string) $request->input('q', '')),
            'estado' => in_array($estado, [self::STATUS_PENDING, self::STATUS_REVIEW, self::STATUS_DONE], true) ? $estado : self::STATUS_ALL,
            'usuario' => $usuario > 0 ? $usuario : null,
            'impronta' => in_array($impronta, ['con', 'sin'], true) ? $impronta : '',
        ];
    }
    /**
     * @param  array{q: string, estado: string, usuario: ?int, impronta: string}  $filters
     * @param  list<string>|null  $with
     */
    public function build(User $staff, array $filters, ?array $with = null): Builder
    {
        $query = $this->scopeService->weaponsQueryForStaff($staff, $with);

        $this->applySearch($query, $filters['q']);
        $this->applyStatus($query, $filters['estado']);

        if ($filters['usuario']) {
            $query->whereHas('fieldUsers', fn (Builder $inner) => $inner->where('users.id', $filters['usuario']));
        }

        if ($filters['impronta'] === 'con') {
            $query->whereRaw('COALESCE(weapons.imprint_valid_until, weapons.imprint_month) >= ?', [now()->format('Y-m')]);
        } elseif ($filters['impronta'] === 'sin') {
            $query->whereRaw('(COALESCE(weapons.imprint_valid_until, weapons.imprint_month) IS NULL OR COALESCE(weapons.imprint_valid_until, weapons.imprint_month) < ?)', [now()->format('Y-m')]);
        }

        return $query;
    }

    /**
     * @return array{total: int, pending: int, review: int, done: int}
     */
    public function summary(User $staff): array
    {
        $base = fn (string $status) => $this->scopeService
            ->weaponsQueryForStaff($staff, [])
            ->tap(fn (Builder $query) => $this->applyStatus($query, $status))
            ->reorder();

        return [
            'total' => $base(self::STATUS_ALL)->count(),
            'pending' => $base(self::STATUS_PENDING)->count(),
            'review' => $base(self::STATUS_REVIEW)->count(),
            'done' => $base(self::STATUS_DONE)->count(),
        ];
    }

    public function applyStatus(Builder $query, string $status): void
    {
        $keys = RevistaWeaponPhotoSlots::keys();
        $required = RevistaWeaponPhotoSlots::requiredCount();
        $stagingTable = (new WeaponPhotoStaging())->getTable();
        $placeholders = implode(',', array_fill(0, count($keys), '?'));

        $inReview = fn (Builder $inner, bool $exists) => $exists
            ? $inner->whereExists($this->stagingExists($stagingTable, $keys))
            : $inner->whereNotExists($this->stagingExists($stagingTable, $keys));
        $official = "(select count(distinct wp.description) from weapon_photos wp where wp.weapon_id = weapons.id and wp.description in ({$placeholders}))";

        match ($status) {
            self::STATUS_REVIEW => $inReview($query, true),
            self::STATUS_DONE => $inReview($query, false)->whereRaw("{$official} >= ?", [...$keys, $required]),
            self::STATUS_PENDING => $inReview($query, false)->whereRaw("{$official} < ?", [...$keys, $required]),
            default => null,
        };
    }

    private function stagingExists(string $table, array $keys): \Closure
    {
        return fn ($sub) => $sub
            ->selectRaw('1')
            ->from($table)
            ->whereColumn($table.'.weapon_id', 'weapons.id')
            ->whereNull($table.'.accepted_at')
            ->whereIn($table.'.description', $keys);
    }

    private function applySearch(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        $like = '%'.$term.'%';
        $query->where(function (Builder $inner) use ($like) {
            $inner
                ->where('serial_number', 'like', $like)
                ->orWhere('internal_code', 'like', $like)
                ->orWhere('brand', 'like', $like)
                ->orWhere('caliber', 'like', $like)
                ->orWhere('weapon_type', 'like', $like)
                ->orWhereHas('activeClientAssignment.client', fn (Builder $q) => $q->where('name', 'like', $like))
                ->orWhereHas('activePostAssignment.post', fn (Builder $q) => $q->where('name', 'like', $like))
                ->orWhereHas('activeWorkerAssignment.worker', fn (Builder $q) => $q->where('name', 'like', $like))
                ->orWhereHas('fieldUsers', fn (Builder $q) => $q->where('users.name', 'like', $like)->orWhere('users.email', 'like', $like));
        });
    }
}
