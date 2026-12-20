<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\User;
use App\Models\Weapon;
use App\Services\WeaponCustodyService;
use App\Support\MapCoordinates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class SupplierController extends Controller
{
    public function __construct(private readonly WeaponCustodyService $custody)
    {
    }

    public function index(Request $request): View|\Illuminate\Http\JsonResponse
    {
        $this->authorizeView($request);

        $search = trim((string) $request->input('q', ''));
        $query = Supplier::query()->withCount('movements')->orderBy('name');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('nit', 'like', '%'.$search.'%')
                    ->orWhere('contact_name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        $suppliers = $query->get();
        $countLabel = $suppliers->count().' '.($suppliers->count() === 1 ? __('proveedor') : __('proveedores'));

        if ($request->expectsJson()) {
            return response()->json([
                'results' => view('suppliers.partials.index_results', compact('suppliers', 'search'))->render(),
                'countLabel' => $countLabel,
            ]);
        }

        return view('suppliers.index', compact('suppliers', 'search', 'countLabel'));
    }

    public function create(Request $request): View
    {
        $this->authorizeManage($request);

        return view('suppliers.form', [
            'supplier' => new Supplier(['type' => Supplier::TYPE_ARMERO]),
            'responsables' => $this->responsables(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage($request);
        $supplier = Supplier::query()->create($this->validated($request));
        $supplier->responsables()->sync($request->input('responsable_ids', []));

        return redirect()->route('suppliers.show', $supplier)->with('status', __('Proveedor creado.'));
    }

    public function show(Request $request, Supplier $supplier): View
    {
        $this->authorizeView($request);
        $supplier->load(['responsables:id,name', 'movements.user:id,name', 'movements.weapon:id,serial_number']);

        $weapons = Weapon::query()
            ->whereHas('activePostAssignment.post', fn ($query) => $query->where('supplier_id', $supplier->id))
            ->orderBy('serial_number')
            ->get(['id', 'serial_number']);

        return view('suppliers.show', [
            'supplier' => $supplier,
            'weapons' => $weapons,
            'canManage' => $request->user()->canManageModule('posts'),
        ]);
    }

    public function edit(Request $request, Supplier $supplier): View
    {
        $this->authorizeManage($request);
        $supplier->load('responsables:id,name');

        return view('suppliers.form', [
            'supplier' => $supplier,
            'responsables' => $this->responsables(),
        ]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorizeManage($request);
        $supplier->update($this->validated($request));
        $supplier->responsables()->sync($request->input('responsable_ids', []));
        $this->refreshPosts($supplier);

        return redirect()->route('suppliers.show', $supplier)->with('status', __('Proveedor actualizado.'));
    }

    public function archive(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorizeManage($request);
        $supplier->update(['archived_at' => $supplier->archived_at ? null : now()]);

        return back()->with('status', $supplier->archived_at ? __('Proveedor archivado.') : __('Proveedor reactivado.'));
    }

    public function destroy(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorizeManage($request);

        $used = $supplier->movements()->exists()
            || $supplier->posts()->whereHas('assignments')->exists();

        if ($used) {
            return back()->withErrors(['supplier' => __('Este proveedor ya recibió movimientos. Puede archivarlo.')]);
        }

        $supplier->posts()->delete();
        $supplier->delete();

        return redirect()->route('suppliers.index')->with('status', __('Proveedor eliminado.'));
    }

    public function movement(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorizeManage($request);

        $data = $request->validate([
            'direction' => ['required', Rule::in(['enviado', 'recibido'])],
            'description' => ['required', 'string', 'max:1000'],
            'weapon_id' => ['nullable', 'integer', 'exists:weapons,id'],
        ]);

        if ($data['direction'] === 'recibido' && filled($data['weapon_id'] ?? null)) {
            try {
                $this->custody->receiveFromSupplier(
                    Weapon::query()->findOrFail($data['weapon_id']),
                    $request->user(),
                    $supplier,
                    $data['description'],
                );
            } catch (RuntimeException $exception) {
                return back()->withErrors(['description' => $exception->getMessage()]);
            }

            return back()->with('status', __('Entrega registrada.'));
        }

        $supplier->movements()->create([
            'direction' => $data['direction'],
            'description' => $data['description'],
            'weapon_id' => $data['weapon_id'] ?? null,
            'user_id' => $request->user()->id,
        ]);

        return back()->with('status', __('Movimiento registrado.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in([Supplier::TYPE_ARMERO, Supplier::TYPE_OTHER])],
            'name' => ['required', 'string', 'max:255'],
            'nit' => ['nullable', 'string', 'max:40'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'neighborhood' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'responsable_ids' => ['nullable', 'array'],
            'responsable_ids.*' => ['integer', 'exists:users,id'],
        ]);

        if ($data['type'] === Supplier::TYPE_ARMERO && ! MapCoordinates::isFilled($data['latitude'] ?? null, $data['longitude'] ?? null)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'address' => __('Un armero necesita ubicación en el mapa.'),
            ]);
        }

        unset($data['responsable_ids']);

        return $data;
    }

    private function refreshPosts(Supplier $supplier): void
    {
        $supplier->posts()->update([
            'name' => $supplier->name,
            'address' => $supplier->address,
            'city' => $supplier->city,
            'department' => $supplier->department,
            'latitude' => $supplier->latitude,
            'longitude' => $supplier->longitude,
        ]);
    }

    private function responsables()
    {
        return User::query()
            ->where('role', User::ROLE_RESPONSABLE)
            ->where('account_kind', '!=', User::KIND_FIELD)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function authorizeView(Request $request): void
    {
        abort_unless($request->user()?->canViewModule('posts'), 403);
    }

    private function authorizeManage(Request $request): void
    {
        abort_unless($request->user()?->canManageModule('posts'), 403);
    }
}
