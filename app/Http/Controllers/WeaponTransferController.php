<?php

namespace App\Http\Controllers;

use App\Events\AssignmentChanged;
use App\Events\TransferChanged;
use App\Models\AmmunitionStock;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Post;
use App\Models\ProviderStock;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponTransfer;
use App\Models\Worker;
use App\Services\WeaponAssignmentService;
use App\Services\WeaponCustodyService;
use App\Services\WeaponHistoryService;
use App\Services\WeaponTransferDispatchService;
use App\Support\PostCustodyRole;
use App\Support\SafeReturnUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class WeaponTransferController extends Controller
{
    public function __construct(
        private readonly WeaponHistoryService $weaponHistory,
        private readonly WeaponTransferDispatchService $dispatch,
        private readonly WeaponCustodyService $custody,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }
        $canManageTransfers = $user->isAdmin() || $user->isResponsibleLevelOne();

        $search = trim((string) $request->input('q', ''));
        $status = $request->input('status', WeaponTransfer::STATUS_PENDING);
        if (! in_array($status, [
            WeaponTransfer::STATUS_PENDING,
            WeaponTransfer::STATUS_ACCEPTED,
            WeaponTransfer::STATUS_REJECTED,
            WeaponTransfer::STATUS_CANCELLED,
        ], true)) {
            $status = WeaponTransfer::STATUS_PENDING;
        }

        $transferRelations = [
            'weapon', 'fromUser', 'toUser', 'fromClient', 'newClient', 'toUser.clients', 'requestedBy',
            'answeredBy', 'destinationPost', 'destinationWorker', 'providerOriginPost',
            'ammunitions' => fn ($query) => $query->where('quantity', '>', 0)->with(['brand', 'caliber', 'originPost']),
        ];

        $transfersQuery = WeaponTransfer::with($transferRelations)
            ->where('status', $status);

        if (! $user->isAdmin() && ! $user->isAuditor()) {
            $transfersQuery->where(function ($q) use ($user) {
                $q->where('to_user_id', $user->id)
                    ->orWhere('from_user_id', $user->id)
                    ->orWhere('requested_by', $user->id);
            });
        }

        if ($search !== '') {
            $transfersQuery->where(function ($builder) use ($search) {
                $builder->whereHas('weapon', function ($weaponQuery) use ($search) {
                    $weaponQuery->where('internal_code', 'like', '%'.$search.'%')
                        ->orWhere('serial_number', 'like', '%'.$search.'%');
                })->orWhereHas('fromClient', function ($clientQuery) use ($search) {
                    $clientQuery->where('name', 'like', '%'.$search.'%');
                })->orWhereHas('newClient', function ($clientQuery) use ($search) {
                    $clientQuery->where('name', 'like', '%'.$search.'%');
                });
            });
        }

        $transfers = $transfersQuery->orderByDesc('requested_at')->get();

        $historyQuery = WeaponTransfer::with($transferRelations)
            ->orderByDesc('requested_at')
            ->limit(250);

        if (! $user->isAdmin() && ! $user->isAuditor()) {
            $historyQuery->where(function ($q) use ($user) {
                $q->where('to_user_id', $user->id)
                    ->orWhere('from_user_id', $user->id)
                    ->orWhere('requested_by', $user->id);
            });
        }

        $historyTransfers = $historyQuery->get();

        $weaponsQuery = Weapon::query()->with([
            'activeClientAssignment.client',
            'activeClientAssignment.responsible',
            'activePostAssignment',
            'activeWorkerAssignment',
            'ammunitionLines' => fn ($query) => $query->where('is_active', true)->with(['brand', 'caliber', 'post']),
        ])->orderByDesc('id');

        if ($user->isResponsible() && ! $user->isAdmin()) {
            $weaponsQuery->whereHas('clientAssignments', function ($assignmentQuery) use ($user) {
                $assignmentQuery->where('responsible_user_id', $user->id)->where('is_active', true);
            });
        }

        $weapons = $canManageTransfers ? $weaponsQuery->get() : collect();
        $transferRecipients = User::whereIn('role', ['RESPONSABLE', 'ADMIN'])
            ->orderBy('name')
            ->get();
        $acceptClients = $user->isAdmin()
            ? Client::orderBy('name')->get()
            : $user->clients()->orderBy('name')->get();

        $acceptPosts = Post::active()->whereIn('client_id', $acceptClients->pluck('id'))->orderBy('name')->get();

        $acceptWorkersQuery = Worker::active()->whereIn('client_id', $acceptClients->pluck('id'))->orderBy('name');
        if (! $user->isAdmin()) {
            $acceptWorkersQuery->where('responsible_user_id', $user->id);
        }
        $acceptWorkers = $acceptWorkersQuery->get();
        $returnQuery = SafeReturnUrl::keep(
            is_string($request->query('return')) ? $request->query('return') : null,
            ['map', 'weapons.index'],
        );
        [$backUrl, $backLabel] = SafeReturnUrl::resolve(
            $returnQuery !== '' ? $returnQuery : null,
            ['map', 'weapons.index'],
            route('dashboard'),
            __('Volver'),
        );
        $transferCatalog = $canManageTransfers
            ? $this->transferCatalog($weapons, $user)
            : ['weapons' => [], 'stocks' => [], 'provider_stocks' => []];

        return view('transfers.index', compact(
            'transfers',
            'historyTransfers',
            'search',
            'status',
            'weapons',
            'transferRecipients',
            'acceptClients',
            'acceptPosts',
            'acceptWorkers',
            'canManageTransfers',
            'returnQuery',
            'backUrl',
            'backLabel',
            'transferCatalog',
        ));
    }

    public function bulkStore(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }
        if (! $user->isAdmin() && ! $user->isResponsibleLevelOne()) {
            abort(403);
        }

        $data = $request->validate([
            'weapon_ids' => ['nullable', 'array'],
            'weapon_ids.*' => ['integer', 'exists:weapons,id'],
            'to_user_id' => ['required', 'exists:users,id'],
            'note' => ['nullable', 'string', 'max:2000'],
            'send_ammo' => ['nullable', 'boolean'],
            'send_provider' => ['nullable', 'boolean'],
            'ammo_explicit' => ['nullable', 'boolean'],
            'providers_explicit' => ['nullable', 'boolean'],
            'ammo_lines' => ['nullable', 'array'],
            'ammo_lines.*.line_id' => ['required', 'integer', 'exists:weapon_ammunition_lines,id'],
            'ammo_lines.*.quantity' => ['required', 'integer', 'min:1'],
            'providers' => ['nullable', 'array'],
            'providers.*' => ['nullable', 'integer', 'min:0'],
            'stock_lines' => ['nullable', 'array'],
            'stock_lines.*.stock_id' => ['required', 'integer', 'exists:ammunition_stocks,id'],
            'stock_lines.*.quantity' => ['required', 'integer', 'min:1'],
            'provider_stocks' => ['nullable', 'array'],
            'provider_stocks.*.post_id' => ['required', 'integer', 'exists:posts,id'],
            'provider_stocks.*.quantity' => ['required', 'integer', 'min:1'],
            'return' => ['nullable', 'string', 'max:2000'],
        ]);

        $weaponIds = array_values(array_unique(array_map('intval', $data['weapon_ids'] ?? [])));
        $stockLines = array_values($data['stock_lines'] ?? []);
        $providerStocks = array_values($data['provider_stocks'] ?? []);

        if ($weaponIds === [] && $stockLines === [] && $providerStocks === []) {
            return back()->withErrors([
                'weapon_ids' => __('Seleccione armas, munición o proveedores de una caja.'),
            ])->withInput();
        }

        $toUser = User::whereIn('role', ['RESPONSABLE', 'ADMIN'])->find($data['to_user_id']);
        if (! $toUser) {
            return back()->withErrors([
                'to_user_id' => 'El destinatario no es válido.',
            ])->withInput();
        }

        $weapons = collect();
        if ($weaponIds !== []) {
            $weaponsQuery = Weapon::query()
                ->with(['activeClientAssignment.client', 'activePostAssignment', 'activeWorkerAssignment'])
                ->whereIn('id', $weaponIds);

            if ($user->isResponsible() && ! $user->isAdmin()) {
                $weaponsQuery->whereHas('clientAssignments', function ($assignmentQuery) use ($user) {
                    $assignmentQuery->where('responsible_user_id', $user->id)->where('is_active', true);
                });
            }

            $weapons = $weaponsQuery->get();

            if ($weapons->count() !== count($weaponIds)) {
                return back()->withErrors([
                    'weapon_ids' => 'Algunas armas seleccionadas no son válidas para transferir.',
                ])->withInput();
            }
        }

        foreach ($weapons as $weapon) {
            if ($weapon->pendingTransfer() !== null) {
                return back()->withErrors([
                    'weapon_ids' => __('Esta arma ya tiene una transferencia pendiente.'),
                ])->withInput();
            }

            $activeAssignment = $weapon->activeClientAssignment;

            if ($activeAssignment) {
                $fromUserId = $activeAssignment->responsible_user_id;
                if (! $user->isAdmin() && $fromUserId !== $user->id) {
                    abort(403);
                }

                if ($toUser->id === $fromUserId) {
                    return back()->withErrors([
                        'to_user_id' => 'El destinatario debe ser diferente al responsable actual.',
                    ])->withInput();
                }

                continue;
            }

            if (! $user->isAdmin()) {
                abort(403, 'Solo el administrador puede transferir armas sin destino operativo.');
            }
        }

        $sendAmmo = $request->boolean('send_ammo');
        $sendProvider = $request->boolean('send_provider');
        $ammoQuantities = null;
        if ($sendAmmo && $request->boolean('ammo_explicit')) {
            $ammoQuantities = [];
            foreach ($data['ammo_lines'] ?? [] as $line) {
                $ammoQuantities[(int) $line['line_id']] = (int) $line['quantity'];
            }
        }
        $providerQuantities = [];
        foreach ($data['providers'] ?? [] as $weaponId => $quantity) {
            $providerQuantities[(int) $weaponId] = (int) $quantity;
        }
        $providersExplicit = $request->boolean('providers_explicit');

        $dispatchedTransfers = [];

        DB::transaction(function () use ($weapons, $user, $toUser, $data, $stockLines, $providerStocks, $sendAmmo, $sendProvider, $ammoQuantities, $providerQuantities, $providersExplicit, &$dispatchedTransfers) {
            foreach ($weapons as $weapon) {
                $activeAssignment = $weapon->activeClientAssignment;
                $providerCount = null;
                if ($sendProvider) {
                    $available = (int) ($weapon->activePostAssignment?->provider_count ?? $weapon->activeWorkerAssignment?->provider_count ?? 0);
                    $providerCount = $providersExplicit
                        ? (int) ($providerQuantities[$weapon->id] ?? 0)
                        : $available;
                    if ($providerCount < 1) {
                        $providerCount = null;
                    }
                }

                $transfer = WeaponTransfer::create([
                    'weapon_id' => $weapon->id,
                    'from_user_id' => $activeAssignment?->responsible_user_id ?? $user->id,
                    'to_user_id' => $toUser->id,
                    'requested_by' => $user->id,
                    'from_client_id' => $activeAssignment?->client_id,
                    'new_client_id' => null,
                    'status' => WeaponTransfer::STATUS_PENDING,
                    'requested_at' => now(),
                    'note' => $data['note'] ?? null,
                    'ammo_count' => null,
                    'provider_count' => $providerCount,
                ]);

                if ($providerCount) {
                    $this->dispatch->holdProviders($transfer, $weapon, $providerCount, $user);
                }

                $ammoCount = $sendAmmo
                    ? $this->dispatch->reserveWeaponAmmunition($transfer, $weapon, $ammoQuantities, $user)
                    : 0;
                if ($ammoCount > 0) {
                    $transfer->update(['ammo_count' => $ammoCount]);
                }

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'transfer_requested',
                    'auditable_type' => WeaponTransfer::class,
                    'auditable_id' => $transfer->id,
                    'before' => null,
                    'after' => [
                        'weapon_id' => $weapon->id,
                        'from_user_id' => $activeAssignment?->responsible_user_id ?? $user->id,
                        'to_user_id' => $toUser->id,
                        'from_client_id' => $activeAssignment?->client_id,
                        'ammo_count' => $ammoCount ?: null,
                        'provider_count' => $providerCount,
                    ],
                ]);

                $detail = __('Destinatario: :name', ['name' => $toUser->name]);
                if ($activeAssignment?->client) {
                    $detail .= "\n".__('Cliente actual: :name', ['name' => $activeAssignment->client->name]);
                }
                if ($ammoCount > 0) {
                    $detail .= "\n".__('Munición reservada: :count', ['count' => $ammoCount]);
                }
                if ($providerCount) {
                    $detail .= "\n".__('Proveedores: :count', ['count' => $providerCount]);
                }

                $this->weaponHistory->recordTransfer(
                    $weapon,
                    $user,
                    __('Transferencia solicitada.'),
                    $data['note'] ?? null,
                    $detail,
                );

                $dispatchedTransfers[] = [
                    'transfer_id' => $transfer->id,
                    'weapon_id' => $weapon->id,
                ];
            }

            if ($stockLines !== [] || $providerStocks !== []) {
                $transfer = WeaponTransfer::create([
                    'weapon_id' => null,
                    'from_user_id' => $user->id,
                    'to_user_id' => $toUser->id,
                    'requested_by' => $user->id,
                    'from_client_id' => null,
                    'new_client_id' => null,
                    'status' => WeaponTransfer::STATUS_PENDING,
                    'requested_at' => now(),
                    'note' => $data['note'] ?? null,
                    'ammo_count' => null,
                    'provider_count' => null,
                ]);

                $ammoCount = $stockLines !== []
                    ? $this->dispatch->reserveStock($transfer, $stockLines, $user)
                    : 0;
                $providerCount = $providerStocks !== []
                    ? $this->dispatch->reserveProviderStock($transfer, $providerStocks, $user)
                    : 0;
                $transfer->update([
                    'ammo_count' => $ammoCount > 0 ? $ammoCount : null,
                    'provider_count' => $providerCount > 0 ? $providerCount : $transfer->provider_count,
                ]);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'transfer_requested',
                    'auditable_type' => WeaponTransfer::class,
                    'auditable_id' => $transfer->id,
                    'before' => null,
                    'after' => [
                        'weapon_id' => null,
                        'to_user_id' => $toUser->id,
                        'ammo_count' => $ammoCount ?: null,
                        'provider_count' => $providerCount ?: null,
                        'stock' => true,
                    ],
                ]);

                $dispatchedTransfers[] = [
                    'transfer_id' => $transfer->id,
                    'weapon_id' => null,
                ];
            }
        });

        foreach ($dispatchedTransfers as $row) {
            event(new TransferChanged('requested', $row['transfer_id'], array_filter([
                'weapon_id' => $row['weapon_id'],
            ])));
        }

        return redirect(SafeReturnUrl::url(
            $request->input('return'),
            ['map', 'weapons.index'],
            route('transfers.index'),
        ))->with('status', 'Transferencias enviadas.');
    }

    public function accept(Request $request, WeaponTransfer $transfer, WeaponAssignmentService $service)
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }
        if (! $user->isAdmin() && ! $user->isResponsibleLevelOne()) {
            abort(403);
        }

        if ($transfer->status !== WeaponTransfer::STATUS_PENDING) {
            return redirect()
                ->route('transfers.index', $request->only(['q', 'status']))
                ->with('transfer_flash_error', __('Esta transferencia ya no está pendiente.'));
        }

        $transfer->load(['weapon', 'toUser.clients', 'destinationPost']);

        if ($transfer->isForMaintenance()) {
            return $this->acceptMaintenanceTransfer($request, $transfer, $service);
        }

        if (! $user->isAdmin() && $transfer->to_user_id !== $user->id) {
            abort(403);
        }

        $validator = Validator::make($request->all(), [
            'client_id' => ['required', 'exists:clients,id'],
            'post_id' => [
                'nullable',
                Rule::exists('posts', 'id')->where(fn ($q) => $q->whereNull('archived_at')),
            ],
            'worker_id' => [
                'nullable',
                Rule::exists('workers', 'id')->where(fn ($q) => $q->whereNull('archived_at')),
            ],
        ]);

        if ($validator->fails()) {
            return $this->redirectTransfersIndexWithAcceptModalContext($request, $transfer, $validator);
        }

        $data = $validator->validated();

        $postId = $data['post_id'] ?? null;
        $workerId = $data['worker_id'] ?? null;

        $weapon = $transfer->weapon;
        $clientId = (int) $data['client_id'];

        $recipientIsActor = $transfer->to_user_id === $user->id;

        $recipientClientCount = $transfer->toUser->clients()->count();
        if ($recipientClientCount === 0) {
            $emptyPortfolioMessage = $recipientIsActor
                ? __('Aún no tienes clientes asignados. Solicita a un administrador que te los asocie antes de aceptar.')
                : __('El destinatario aún no tiene clientes en cartera. Asócielos antes de aceptar.');

            return redirect()
                ->route('transfers.index', $request->only(['q', 'status']))
                ->withErrors([
                    'client_id' => $emptyPortfolioMessage,
                ])
                ->withInput($request->only(['client_id', 'post_id', 'worker_id']))
                ->with('reopen_accept_transfer', $this->acceptTransferModalPayload($transfer));
        }

        $inPortfolio = $transfer->toUser->clients()->whereKey($clientId)->exists();
        if (! $inPortfolio) {
            $notInPortfolioMessage = $recipientIsActor
                ? __('Ese cliente no es de tu cartera. Elige otro cliente o cancela.')
                : __('Ese cliente no pertenece a la cartera del destinatario. Elija otro cliente o cancele.');

            return redirect()
                ->route('transfers.index', $request->only(['q', 'status']))
                ->withErrors([
                    'client_id' => $notInPortfolioMessage,
                ])
                ->withInput($request->only(['client_id', 'post_id', 'worker_id']))
                ->with('reopen_accept_transfer', $this->acceptTransferModalPayload($transfer));
        }

        if ($postId) {
            $post = Post::findOrFail($postId);
            if ($post->isArchived()) {
                return redirect()
                    ->route('transfers.index', $request->only(['q', 'status']))
                    ->withErrors(['post_id' => __('El puesto está archivado.')])
                    ->withInput($request->only(['client_id', 'post_id', 'worker_id']))
                    ->with('reopen_accept_transfer', $this->acceptTransferModalPayload($transfer));
            }
            if ($post->client_id !== $clientId) {
                return redirect()
                    ->route('transfers.index', $request->only(['q', 'status']))
                    ->withErrors(['post_id' => __('El puesto seleccionado no pertenece al cliente elegido.')])
                    ->withInput($request->only(['client_id', 'post_id', 'worker_id']))
                    ->with('reopen_accept_transfer', $this->acceptTransferModalPayload($transfer));
            }
        }

        if ($workerId) {
            $worker = Worker::findOrFail($workerId);
            if ($worker->isArchived()) {
                return redirect()
                    ->route('transfers.index', $request->only(['q', 'status']))
                    ->withErrors(['worker_id' => __('El trabajador está archivado.')])
                    ->withInput($request->only(['client_id', 'post_id', 'worker_id']))
                    ->with('reopen_accept_transfer', $this->acceptTransferModalPayload($transfer));
            }
            if ($worker->client_id !== $clientId) {
                return redirect()
                    ->route('transfers.index', $request->only(['q', 'status']))
                    ->withErrors(['worker_id' => __('El trabajador seleccionado no pertenece al cliente elegido.')])
                    ->withInput($request->only(['client_id', 'post_id', 'worker_id']))
                    ->with('reopen_accept_transfer', $this->acceptTransferModalPayload($transfer));
            }
            if (! $user->isAdmin() && $worker->responsible_user_id !== $user->id) {
                return redirect()
                    ->route('transfers.index', $request->only(['q', 'status']))
                    ->withErrors(['worker_id' => __('Solo puede asignar trabajadores a su cargo.')])
                    ->withInput($request->only(['client_id', 'post_id', 'worker_id']))
                    ->with('reopen_accept_transfer', $this->acceptTransferModalPayload($transfer));
            }
        }

        $post = $postId ? Post::query()->findOrFail($postId) : null;

        DB::transaction(function () use ($transfer, $weapon, $service, $clientId, $user, $postId, $workerId, $post) {
            if ($weapon) {
                $this->closeInternalAssignments($weapon, $user);

                $service->assignClient(
                    $weapon,
                    $clientId,
                    $transfer->toUser,
                    $user,
                    now()->toDateString(),
                    $transfer->note
                );

                $this->assignInternalDestination(
                    $weapon,
                    $user,
                    $clientId,
                    $postId,
                    $workerId,
                    null,
                    $this->dispatch->providersForAssignment($transfer, $post)
                );
            }

            $this->dispatch->deliver($transfer, $post, $user);

            $transfer->update([
                'status' => WeaponTransfer::STATUS_ACCEPTED,
                'accepted_by' => $user->id,
                'answered_by' => $user->id,
                'answered_at' => now(),
                'new_client_id' => $clientId,
                'destination_post_id' => $postId,
                'destination_worker_id' => $workerId,
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'transfer_accepted',
                'auditable_type' => WeaponTransfer::class,
                'auditable_id' => $transfer->id,
                'before' => ['status' => WeaponTransfer::STATUS_PENDING],
                'after' => ['status' => WeaponTransfer::STATUS_ACCEPTED, 'client_id' => $clientId],
            ]);

            $client = Client::query()->find($clientId);
            $detail = __('Aceptada por: :name', ['name' => $user->name]);
            if ($client) {
                $detail .= "\n".__('Nuevo cliente: :name', ['name' => $client->name]);
            }

            if ($weapon) {
                $this->weaponHistory->recordTransfer(
                    $weapon,
                    $user,
                    __('Transferencia aceptada.'),
                    $transfer->note,
                    $detail,
                );
            }
        });

        event(new TransferChanged('accepted', $transfer->id, array_filter(['weapon_id' => $weapon?->id])));
        if ($weapon) {
            event(new AssignmentChanged('updated', $weapon->id, ['transfer_id' => $transfer->id]));
        }

        return redirect()->route('transfers.index')->with('status', 'Transferencia aceptada.');
    }

    public function cancel(Request $request, WeaponTransfer $transfer, WeaponAssignmentService $service)
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        if ($transfer->status !== WeaponTransfer::STATUS_PENDING) {
            return redirect()
                ->route('transfers.index', $request->only(['q', 'status']))
                ->with('transfer_flash_error', __('Esta transferencia ya no está pendiente.'));
        }

        $allowed = $user->isAdmin()
            || $transfer->requested_by === $user->id
            || $transfer->to_user_id === $user->id;

        if (! $allowed) {
            abort(403);
        }

        $this->closePending($transfer, $user, $service, WeaponTransfer::STATUS_CANCELLED);

        return redirect()->route('transfers.index')->with('status', __('Transferencia cancelada.'));
    }

    public function reject(Request $request, WeaponTransfer $transfer, WeaponAssignmentService $service)
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }
        if (! $user->isAdmin() && ! $user->isResponsibleLevelOne()) {
            abort(403);
        }

        if ($transfer->status !== WeaponTransfer::STATUS_PENDING) {
            return redirect()
                ->route('transfers.index', $request->only(['q', 'status']))
                ->with('transfer_flash_error', __('Esta transferencia ya no está pendiente.'));
        }

        $allowed = $user->isAdmin()
            || (int) $transfer->to_user_id === (int) $user->id
            || ($transfer->isForMaintenance() && $this->custody->canAcceptMaintenanceTransfer($user, $transfer));

        if (! $allowed) {
            abort(403);
        }

        $this->closePending($transfer, $user, $service, WeaponTransfer::STATUS_REJECTED);

        return redirect()->route('transfers.index')->with('status', __('Transferencia rechazada.'));
    }

    /**
     * Cancela o rechaza una transferencia pendiente: libera reservas y devuelve munición y cargadores.
     */
    private function closePending(WeaponTransfer $transfer, User $user, WeaponAssignmentService $service, string $finalStatus): void
    {
        $rejected = $finalStatus === WeaponTransfer::STATUS_REJECTED;
        $weapon = $transfer->weapon()->first();
        $transfer->setRelation('weapon', $weapon);

        DB::transaction(function () use ($transfer, $weapon, $user, $service, $finalStatus, $rejected) {
            $this->dispatch->release($transfer, $user);

            if ($weapon !== null) {
                $weapon->refresh();
                $needsLegacyRestore = ! $weapon->activeClientAssignment()->exists()
                    && $transfer->from_client_id
                    && $transfer->from_user_id;
                if ($needsLegacyRestore) {
                    $fromResponsible = User::find($transfer->from_user_id);
                    if ($fromResponsible) {
                        $service->assignClient(
                            $weapon,
                            (int) $transfer->from_client_id,
                            $fromResponsible,
                            $user,
                            now()->toDateString(),
                            $rejected
                                ? __('Reversión por rechazo de transferencia.')
                                : __('Reversión por cancelación de transferencia.')
                        );
                    }
                }
            }

            $transfer->update([
                'status' => $finalStatus,
                'answered_by' => $user->id,
                'answered_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'action' => $rejected ? 'transfer_rejected' : 'transfer_cancelled',
                'auditable_type' => WeaponTransfer::class,
                'auditable_id' => $transfer->id,
                'before' => ['status' => WeaponTransfer::STATUS_PENDING],
                'after' => ['status' => $finalStatus],
            ]);

            if ($weapon) {
                $this->weaponHistory->recordTransfer(
                    $weapon,
                    $user,
                    $rejected ? __('Transferencia rechazada.') : __('Transferencia cancelada.'),
                    $transfer->note,
                    ($rejected ? __('Rechazada por: :name', ['name' => $user->name]) : __('Cancelada por: :name', ['name' => $user->name])),
                );
            }
        });

        $action = $rejected ? 'rejected' : 'cancelled';
        if ($weapon) {
            event(new TransferChanged($action, $transfer->id, ['weapon_id' => $weapon->id]));
            event(new AssignmentChanged('updated', $weapon->id, ['transfer_id' => $transfer->id]));
        } else {
            event(new TransferChanged($action, $transfer->id, []));
        }
    }

    /**
     * @return array{action: string, weapon_code: string, allowed_client_ids: string}
     */
    private function acceptTransferModalPayload(WeaponTransfer $transfer): array
    {
        $transfer->loadMissing(['toUser.clients', 'weapon']);

        return [
            'action' => route('transfers.accept', $transfer),
            'weapon_code' => (string) ($transfer->weapon?->serial_number ?? $transfer->weapon?->internal_code ?? $transfer->weapon_id),
            'allowed_client_ids' => $transfer->toUser?->clients->pluck('id')->implode(',') ?? '',
        ];
    }

    private function redirectTransfersIndexWithAcceptModalContext(Request $request, WeaponTransfer $transfer, \Illuminate\Contracts\Validation\Validator $validator): RedirectResponse
    {
        return redirect()
            ->route('transfers.index', $request->only(['q', 'status']))
            ->withErrors($validator)
            ->withInput($request->only(['client_id', 'post_id', 'worker_id']))
            ->with('reopen_accept_transfer', $this->acceptTransferModalPayload($transfer));
    }

    private function retireClientAssignment(Weapon $weapon, User $actor): void
    {
        $active = $weapon->activeClientAssignment()->first();
        if (! $active) {
            return;
        }

        $active->update([
            'end_at' => now()->toDateString(),
            'is_active' => null,
        ]);

        AuditLog::create([
            'user_id' => $actor->id,
            'action' => 'client_assignment_closed_for_transfer',
            'auditable_type' => $active::class,
            'auditable_id' => $active->id,
            'before' => [
                'client_id' => $active->client_id,
                'start_at' => $active->start_at?->toDateString(),
                'end_at' => null,
                'is_active' => true,
            ],
            'after' => [
                'client_id' => $active->client_id,
                'start_at' => $active->start_at?->toDateString(),
                'end_at' => $active->end_at?->toDateString(),
                'is_active' => null,
            ],
        ]);
    }

    private function acceptMaintenanceTransfer(
        Request $request,
        WeaponTransfer $transfer,
        WeaponAssignmentService $service,
    ): RedirectResponse {
        $user = $request->user();
        if (! $user || ! $this->custody->canAcceptMaintenanceTransfer($user, $transfer)) {
            abort(403);
        }

        $destination = $transfer->destinationPost;
        if (! $destination || $destination->custody_role !== PostCustodyRole::ARMERILLO || $destination->isArchived()) {
            return redirect()
                ->route('transfers.index', $request->only(['q', 'status']))
                ->with('transfer_flash_error', __('El armerillo de destino para mantenimiento no está disponible.'));
        }

        $weapon = $transfer->weapon;
        if (! $weapon) {
            return redirect()
                ->route('transfers.index', $request->only(['q', 'status']))
                ->with('transfer_flash_error', __('La solicitud para mantenimiento no tiene arma.'));
        }

        $clientId = (int) $destination->client_id;
        $responsible = $transfer->toUser;

        DB::transaction(function () use ($transfer, $weapon, $service, $clientId, $user, $destination, $responsible) {
            $this->closeInternalAssignments($weapon, $user);

            $service->assignClient(
                $weapon,
                $clientId,
                $responsible,
                $user,
                now()->toDateString(),
                $transfer->note
            );

            $this->assignInternalDestination(
                $weapon,
                $user,
                $clientId,
                (int) $destination->id,
                null,
                null,
                null,
                true,
            );

            $this->dispatch->deliver($transfer, $destination, $user);

            $transfer->update([
                'status' => WeaponTransfer::STATUS_ACCEPTED,
                'accepted_by' => $user->id,
                'answered_by' => $user->id,
                'answered_at' => now(),
                'new_client_id' => $clientId,
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'maintenance_transfer_accepted',
                'auditable_type' => WeaponTransfer::class,
                'auditable_id' => $transfer->id,
                'before' => ['status' => WeaponTransfer::STATUS_PENDING],
                'after' => [
                    'status' => WeaponTransfer::STATUS_ACCEPTED,
                    'client_id' => $clientId,
                    'destination_post_id' => $destination->id,
                    'for_maintenance' => true,
                ],
            ]);

            $this->weaponHistory->recordTransfer(
                $weapon,
                $user,
                __('Solicitud para mantenimiento aceptada.'),
                $transfer->note,
                __('Armerillo: :name', ['name' => $destination->name]),
            );
        });

        event(new TransferChanged('accepted', $transfer->id, ['weapon_id' => $weapon->id]));
        event(new AssignmentChanged('updated', $weapon->id, ['transfer_id' => $transfer->id]));

        return redirect()
            ->route('transfers.index')
            ->with('status', __('Solicitud para mantenimiento aceptada.'));
    }

    private function closeInternalAssignments(Weapon $weapon, User $actor): void
    {
        $now = now()->toDateString();
        $activePost = $weapon->activePostAssignment()->first();
        if ($activePost) {
            $activePost->update([
                'end_at' => $now,
                'is_active' => null,
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'internal_post_closed_for_transfer',
                'auditable_type' => $activePost::class,
                'auditable_id' => $activePost->id,
                'before' => [
                    'post_id' => $activePost->post_id,
                    'start_at' => $activePost->start_at?->toDateString(),
                    'end_at' => null,
                    'is_active' => true,
                ],
                'after' => [
                    'post_id' => $activePost->post_id,
                    'start_at' => $activePost->start_at?->toDateString(),
                    'end_at' => $activePost->end_at?->toDateString(),
                    'is_active' => null,
                ],
            ]);
        }

        $activeWorker = $weapon->activeWorkerAssignment()->first();
        if ($activeWorker) {
            $activeWorker->update([
                'end_at' => $now,
                'is_active' => null,
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'internal_worker_closed_for_transfer',
                'auditable_type' => $activeWorker::class,
                'auditable_id' => $activeWorker->id,
                'before' => [
                    'worker_id' => $activeWorker->worker_id,
                    'start_at' => $activeWorker->start_at?->toDateString(),
                    'end_at' => null,
                    'is_active' => true,
                ],
                'after' => [
                    'worker_id' => $activeWorker->worker_id,
                    'start_at' => $activeWorker->start_at?->toDateString(),
                    'end_at' => $activeWorker->end_at?->toDateString(),
                    'is_active' => null,
                ],
            ]);
        }
    }

    private function assignInternalDestination(
        Weapon $weapon,
        User $actor,
        int $clientId,
        ?int $postId,
        ?int $workerId,
        ?int $ammoCount = null,
        ?int $providerCount = null,
        bool $forMaintenance = false,
    ): void {
        if (! $postId && ! $workerId) {
            return;
        }

        if ($postId) {
            $post = Post::findOrFail($postId);
            if ($post->isArchived()) {
                abort(422, 'El puesto está archivado.');
            }
            if ($post->client_id !== $clientId) {
                abort(422, 'El puesto seleccionado no pertenece al cliente.');
            }

            $assignment = $weapon->postAssignments()->create([
                'post_id' => $post->id,
                'assigned_by' => $actor->id,
                'start_at' => now()->toDateString(),
                'is_active' => true,
                'for_maintenance' => $forMaintenance,
                'ammo_count' => $ammoCount,
                'provider_count' => $providerCount,
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'internal_assigned_post',
                'auditable_type' => $assignment::class,
                'auditable_id' => $assignment->id,
                'before' => null,
                'after' => [
                    'post_id' => $post->id,
                    'assignment_id' => $assignment->id,
                ],
            ]);
        }

        if (! $workerId) {
            return;
        }

        $worker = Worker::findOrFail($workerId);
        if ($worker->isArchived()) {
            abort(422, 'El trabajador está archivado.');
        }
        if ($worker->client_id !== $clientId) {
            abort(422, 'El trabajador seleccionado no pertenece al cliente.');
        }

        $assignment = $weapon->workerAssignments()->create([
            'worker_id' => $worker->id,
            'assigned_by' => $actor->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'ammo_count' => $ammoCount,
            'provider_count' => $providerCount,
        ]);

        AuditLog::create([
            'user_id' => $actor->id,
            'action' => 'internal_assigned_worker',
            'auditable_type' => $assignment::class,
            'auditable_id' => $assignment->id,
            'before' => null,
            'after' => [
                'worker_id' => $worker->id,
                'assignment_id' => $assignment->id,
            ],
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Weapon>  $weapons
     * @return array{weapons: list<array<string, mixed>>, stocks: list<array<string, mixed>>, provider_stocks: list<array<string, mixed>>}
     */
    private function transferCatalog($weapons, User $user): array
    {
        $weaponRows = [];
        foreach ($weapons as $weapon) {
            $lines = [];
            foreach ($weapon->ammunitionLines as $line) {
                $lines[] = [
                    'id' => $line->id,
                    'brand' => $line->brand?->name ?? '',
                    'caliber' => $line->caliber?->name ?? '',
                    'lot' => (string) $line->lot,
                    'quantity' => (int) $line->quantity,
                    'post' => $line->post?->name ?? '',
                ];
            }

            $weaponRows[] = [
                'id' => $weapon->id,
                'serial' => (string) ($weapon->serial_number ?: $weapon->internal_code),
                'providers' => (int) ($weapon->activePostAssignment?->provider_count ?? $weapon->activeWorkerAssignment?->provider_count ?? 0),
                'lines' => $lines,
            ];
        }

        $stocks = AmmunitionStock::query()
            ->where('quantity', '>', 0)
            ->whereHas('post', function ($query) use ($user) {
                $query->where('custody_role', PostCustodyRole::ARMERILLO)->whereNull('archived_at');
                if (! $user->isAdmin()) {
                    $query->where('owner_responsible_user_id', $user->id);
                }
            })
            ->with(['brand', 'caliber', 'post'])
            ->orderBy('id')
            ->get()
            ->map(fn (AmmunitionStock $stock): array => [
                'id' => $stock->id,
                'brand' => $stock->brand?->name ?? '',
                'caliber' => $stock->caliber?->name ?? '',
                'lot' => (string) $stock->lot,
                'quantity' => (int) $stock->quantity,
                'post' => $stock->post?->name ?? '',
            ])
            ->values()
            ->all();

        $providerStocks = ProviderStock::query()
            ->where('quantity', '>', 0)
            ->whereHas('post', function ($query) use ($user) {
                $query->where('custody_role', PostCustodyRole::ARMERILLO)->whereNull('archived_at');
                if (! $user->isAdmin()) {
                    $query->where('owner_responsible_user_id', $user->id);
                }
            })
            ->with(['post', 'brand:id,name'])
            ->orderBy('id')
            ->get()
            ->map(fn (ProviderStock $stock): array => [
                'stock_id' => $stock->id,
                'post_id' => $stock->post_id,
                'brand' => $stock->brand?->name ?? '',
                'weapon_type' => (string) $stock->weapon_type,
                'quantity' => (int) $stock->quantity,
                'post' => $stock->post?->name ?? '',
            ])
            ->values()
            ->all();

        return ['weapons' => $weaponRows, 'stocks' => $stocks, 'provider_stocks' => $providerStocks];
    }
}
