<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Models\User;
use App\Models\Weapon;
use App\Support\PostCustodyRole;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Inventario por responsable. Cada métrica sale de una consulta agregada (sin N+1).
 *
 * Criterios:
 *  - Clientes, instalaciones, trabajadores y puestos: los de los clientes de la cartera (`user_clients`), sin archivados.
 *  - Armerillos: puestos con custodia armerillo o armerillo para mantenimiento.
 *  - Armas: asignaciones activas a su nombre (`weapon_client_assignments`).
 *  - Cargadores y munición "en armerillo": stock de los armerillos de los que es dueño.
 *  - Cargadores y munición "en armas": lo cargado en sus armas (nunca se solapa con el stock del armerillo,
 *    porque asignar a un arma descuenta del stock).
 *
 * @phpstan-type Row array{
 *     user: ?User, label: string, email: ?string, clients: int, installations: int, workers: int, posts: int,
 *     armerillos: int, weapons: int, weapons_custody: int, providers_post: int, providers_weapons: int,
 *     ammo_post: int, ammo_weapons: int
 * }
 */
final class ResponsibleInventoryService
{
    private const NUMERIC_KEYS = [
        'clients', 'installations', 'workers', 'posts', 'armerillos', 'weapons', 'weapons_custody',
        'providers_post', 'providers_weapons', 'ammo_post', 'ammo_weapons',
    ];

    /**
     * @return array{rows: Collection<int, array<string, mixed>>, unassigned: ?array<string, mixed>, totals: array<string, int>}
     */
    public function build(User $viewer, string $search = ''): array
    {
        $onlyOwn = ! $viewer->isAdmin() && ! $viewer->isAuditor();

        $users = $this->responsibles($viewer, $onlyOwn, $search);
        $ids = $users->pluck('id')->all();

        $clients = $this->portfolioCount('c.id', fn (QueryBuilder $q) => $q);
        $installations = $this->portfolioCount('i.id', fn (QueryBuilder $q) => $q
            ->join('installations as i', 'i.client_id', '=', 'uc.client_id')->whereNull('i.archived_at'));
        $workers = $this->portfolioCount('w.id', fn (QueryBuilder $q) => $q
            ->join('workers as w', 'w.client_id', '=', 'uc.client_id')->whereNull('w.archived_at'));
        $posts = $this->portfolioCount('p.id', fn (QueryBuilder $q) => $q
            ->join('posts as p', 'p.client_id', '=', 'uc.client_id')->whereNull('p.archived_at'));
        $armerillos = $this->portfolioCount('p.id', fn (QueryBuilder $q) => $q
            ->join('posts as p', 'p.client_id', '=', 'uc.client_id')
            ->whereNull('p.archived_at')
            ->whereIn('p.custody_role', $this->armerilloRoles()));

        $weapons = DB::table('weapon_client_assignments as a')
            ->where('a.is_active', true)
            ->groupBy('a.responsible_user_id')
            ->select('a.responsible_user_id as owner', DB::raw('count(distinct a.weapon_id) as total'))
            ->pluck('total', 'owner');

        $weaponsCustody = DB::table('weapon_client_assignments as a')
            ->join('weapon_post_assignments as wp', function ($join) {
                $join->on('wp.weapon_id', '=', 'a.weapon_id')->where('wp.is_active', true);
            })
            ->join('posts as p', 'p.id', '=', 'wp.post_id')
            ->where('a.is_active', true)
            ->whereIn('p.custody_role', PostCustodyRole::all())
            ->groupBy('a.responsible_user_id')
            ->select('a.responsible_user_id as owner', DB::raw('count(distinct a.weapon_id) as total'))
            ->pluck('total', 'owner');

        $providersPost = $this->armerilloStock('provider_stocks')->pluck('total', 'owner');
        $ammoPost = $this->armerilloStock('ammunition_stocks')->pluck('total', 'owner');

        $providersWeapons = $this->providersOnWeapons()->pluck('total', 'owner');

        $ammoWeapons = DB::table('weapon_ammunition_lines as l')
            ->join('weapon_client_assignments as a', function ($join) {
                $join->on('a.weapon_id', '=', 'l.weapon_id')->where('a.is_active', true);
            })
            ->where('l.is_active', true)
            ->groupBy('a.responsible_user_id')
            ->select('a.responsible_user_id as owner', DB::raw('sum(l.quantity) as total'))
            ->pluck('total', 'owner');

        $rows = $users->map(function (User $user) use (
            $clients, $installations, $workers, $posts, $armerillos, $weapons, $weaponsCustody,
            $providersPost, $providersWeapons, $ammoPost, $ammoWeapons,
        ): array {
            $id = $user->id;

            return [
                'user' => $user,
                'label' => $user->name,
                'email' => $user->email,
                'clients' => (int) ($clients[$id] ?? 0),
                'installations' => (int) ($installations[$id] ?? 0),
                'workers' => (int) ($workers[$id] ?? 0),
                'posts' => (int) ($posts[$id] ?? 0),
                'armerillos' => (int) ($armerillos[$id] ?? 0),
                'weapons' => (int) ($weapons[$id] ?? 0),
                'weapons_custody' => (int) ($weaponsCustody[$id] ?? 0),
                'providers_post' => (int) ($providersPost[$id] ?? 0),
                'providers_weapons' => (int) ($providersWeapons[$id] ?? 0),
                'ammo_post' => (int) ($ammoPost[$id] ?? 0),
                'ammo_weapons' => (int) ($ammoWeapons[$id] ?? 0),
            ];
        })->values();

        $unassigned = $onlyOwn || $search !== '' ? null : $this->unassignedRow();

        $all = $unassigned ? $rows->push($unassigned) : $rows;

        return [
            'rows' => $rows,
            'unassigned' => $unassigned,
            'totals' => $this->totals($all),
        ];
    }

    /**
     * Totales de armas para el hub.
     *
     * @return array{weapons: int, unassigned: int}
     */
    public function weaponTotals(): array
    {
        return [
            'weapons' => Weapon::query()->count(),
            'unassigned' => Weapon::query()
                ->whereDoesntHave('clientAssignments', fn ($q) => $q->where('is_active', true))
                ->count(),
        ];
    }

    /**
     * @return Collection<int, User>
     */
    private function responsibles(User $viewer, bool $onlyOwn, string $search): Collection
    {
        $query = User::query()
            ->directoryVisible()
            ->where('account_kind', User::KIND_PLATFORM)
            ->where(function ($q) {
                $q->where('role', User::ROLE_RESPONSABLE)
                    ->orWhereIn('id', DB::table('weapon_client_assignments')
                        ->where('is_active', true)
                        ->select('responsible_user_id'))
                    ->orWhereIn('id', DB::table('user_clients')->select('user_id'));
            })
            ->orderBy('name');

        if ($onlyOwn) {
            $query->whereKey($viewer->id);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        return $query->get(['id', 'name', 'email', 'role', 'is_active']);
    }

    /**
     * @param  callable(QueryBuilder): QueryBuilder  $extend
     * @return Collection<int|string, mixed>
     */
    private function portfolioCount(string $column, callable $extend): Collection
    {
        $query = DB::table('user_clients as uc')
            ->join('clients as c', 'c.id', '=', 'uc.client_id')
            ->whereNull('c.archived_at');

        $query = $extend($query);

        return $query
            ->groupBy('uc.user_id')
            ->select('uc.user_id as owner', DB::raw('count(distinct '.$column.') as total'))
            ->pluck('total', 'owner');
    }

    /**
     * @return list<string>
     */
    private function armerilloRoles(): array
    {
        return [PostCustodyRole::ARMERILLO, PostCustodyRole::ARMERILLO_PARA_MANTENIMIENTO];
    }

    private function armerilloStock(string $table): \Illuminate\Database\Query\Builder
    {
        return DB::table($table.' as s')
            ->join('posts as p', 'p.id', '=', 's.post_id')
            ->whereNull('p.archived_at')
            ->whereIn('p.custody_role', $this->armerilloRoles())
            ->groupBy('p.owner_responsible_user_id')
            ->select('p.owner_responsible_user_id as owner', DB::raw('sum(s.quantity) as total'));
    }

    private function providersOnWeapons(): \Illuminate\Database\Query\Builder
    {
        $post = DB::table('weapon_post_assignments as wp')
            ->join('weapon_client_assignments as a', function ($join) {
                $join->on('a.weapon_id', '=', 'wp.weapon_id')->where('a.is_active', true);
            })
            ->where('wp.is_active', true)
            ->select('a.responsible_user_id as owner', DB::raw('coalesce(wp.provider_count, 0) as qty'));

        $worker = DB::table('weapon_worker_assignments as ww')
            ->join('weapon_client_assignments as a', function ($join) {
                $join->on('a.weapon_id', '=', 'ww.weapon_id')->where('a.is_active', true);
            })
            ->where('ww.is_active', true)
            ->select('a.responsible_user_id as owner', DB::raw('coalesce(ww.provider_count, 0) as qty'));

        return DB::query()
            ->fromSub($post->unionAll($worker), 'pc')
            ->groupBy('owner')
            ->select('owner', DB::raw('sum(qty) as total'));
    }

    /**
     * Fila "Sin responsable / sin destino".
     *
     * @return array<string, mixed>
     */
    private function unassignedRow(): array
    {
        $clientIds = fn () => DB::table('user_clients')->select('client_id');

        $unassignedWeapons = Weapon::query()
            ->whereDoesntHave('clientAssignments', fn ($q) => $q->where('is_active', true));

        $weaponIds = (clone $unassignedWeapons)->pluck('weapons.id');

        $clientsBase = fn (string $table) => DB::table($table.' as t')
            ->join('clients as c', 'c.id', '=', 't.client_id')
            ->whereNull('c.archived_at')
            ->whereNotIn('t.client_id', $clientIds());

        return [
            'user' => null,
            'label' => __('Sin responsable / sin destino'),
            'email' => null,
            'clients' => (int) DB::table('clients as c')->whereNull('c.archived_at')->whereNotIn('c.id', $clientIds())->count(),
            'installations' => (int) $clientsBase('installations')->whereNull('t.archived_at')->count(),
            'workers' => (int) $clientsBase('workers')->whereNull('t.archived_at')->count(),
            'posts' => (int) $clientsBase('posts')->whereNull('t.archived_at')->count(),
            'armerillos' => (int) $clientsBase('posts')->whereNull('t.archived_at')
                ->whereIn('t.custody_role', $this->armerilloRoles())->count(),
            'weapons' => $weaponIds->count(),
            'weapons_custody' => $weaponIds->isEmpty() ? 0 : (int) DB::table('weapon_post_assignments as wp')
                ->join('posts as p', 'p.id', '=', 'wp.post_id')
                ->where('wp.is_active', true)
                ->whereIn('wp.weapon_id', $weaponIds)
                ->whereIn('p.custody_role', PostCustodyRole::all())
                ->count(DB::raw('distinct wp.weapon_id')),
            'providers_post' => (int) DB::table('provider_stocks as s')
                ->join('posts as p', 'p.id', '=', 's.post_id')
                ->whereNull('p.archived_at')
                ->whereIn('p.custody_role', $this->armerilloRoles())
                ->whereNull('p.owner_responsible_user_id')
                ->sum('s.quantity'),
            'providers_weapons' => $weaponIds->isEmpty() ? 0 : (int) DB::table('weapon_post_assignments')
                ->where('is_active', true)->whereIn('weapon_id', $weaponIds)->sum('provider_count')
                + (int) DB::table('weapon_worker_assignments')
                    ->where('is_active', true)->whereIn('weapon_id', $weaponIds)->sum('provider_count'),
            'ammo_post' => (int) DB::table('ammunition_stocks as s')
                ->join('posts as p', 'p.id', '=', 's.post_id')
                ->whereNull('p.archived_at')
                ->whereIn('p.custody_role', $this->armerilloRoles())
                ->whereNull('p.owner_responsible_user_id')
                ->sum('s.quantity'),
            'ammo_weapons' => $weaponIds->isEmpty() ? 0 : (int) DB::table('weapon_ammunition_lines')
                ->where('is_active', true)->whereIn('weapon_id', $weaponIds)->sum('quantity'),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, int>
     */
    private function totals(Collection $rows): array
    {
        $totals = [];
        foreach (self::NUMERIC_KEYS as $key) {
            $totals[$key] = (int) $rows->sum($key);
        }

        return $totals;
    }
}
