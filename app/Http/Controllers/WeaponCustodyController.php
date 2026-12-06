<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Supplier;
use App\Models\Weapon;
use App\Services\OwnCompanyClientService;
use App\Support\PostCustodyRole;
use App\Services\WeaponCustodyService;
use Illuminate\Http\Request;
use RuntimeException;

class WeaponCustodyController extends Controller
{
    public function __construct(
        private readonly WeaponCustodyService $custody,
        private readonly OwnCompanyClientService $ownCompany,
    ) {}

    public function moveToArmerillo(Request $request, Weapon $weapon)
    {
        $this->authorize('manageCustody', $weapon);

        $data = $request->validate([
            'post_id' => ['required', 'integer', 'exists:posts,id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->custody->moveToArmerillo($weapon, $request->user(), $this->armerillo($data['post_id']), $data['reason'] ?? null);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['custody' => $exception->getMessage()]);
        }

        return redirect()
            ->route('weapons.show', $weapon)
            ->with('status', __('Arma ubicada en el armerillo seleccionado.'));
    }

    public function moveToParaMantenimiento(Request $request, Weapon $weapon)
    {
        $this->authorize('manageCustody', $weapon);

        $data = $request->validate([
            'post_id' => ['nullable', 'integer', 'exists:posts,id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $post = isset($data['post_id']) ? $this->armerillo((int) $data['post_id']) : null;

        try {
            $pending = $this->custody->moveToParaMantenimiento(
                $weapon,
                $request->user(),
                $post,
                $data['reason'] ?? null,
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['custody' => $exception->getMessage()]);
        }

        return redirect()
            ->route('weapons.show', $weapon)
            ->with('status', $pending
                ? __('Solicitud para mantenimiento enviada. Queda pendiente de aceptación en Mi empresa.')
                : __('Arma marcada en el armerillo para mantenimiento.'));
    }

    public function moveToArmero(Request $request, Weapon $weapon)
    {
        $this->authorize('manageCustody', $weapon);

        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->custody->moveToArmero(
                $weapon,
                $request->user(),
                Supplier::query()->findOrFail($data['supplier_id']),
                $data['description'],
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['custody' => $exception->getMessage()]);
        }

        return redirect()
            ->route('weapons.show', $weapon)
            ->with('status', __('Arma enviada al armero seleccionado.'));
    }

    public function searchArmerillos(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $user = $request->user();
        $central = $this->ownCompany->ensureCentralArmerillo();

        $posts = $this->custody->visibleArmerillosQuery($user)
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', '%'.$term.'%')
                        ->orWhereHas('installation', fn ($installation) => $installation->where('name', 'like', '%'.$term.'%'))
                        ->orWhereHas('client', fn ($client) => $client->where('name', 'like', '%'.$term.'%'));
                });
            })
            ->with(['installation:id,name', 'client:id,name'])
            ->orderBy('name')
            ->limit(20)
            ->get()
            ->map(fn (Post $post) => [
                'id' => $post->id,
                'name' => $post->name,
                'installation' => $post->installation?->name,
                'client' => $post->client?->name,
                'is_central' => $central !== null && (int) $post->id === (int) $central->id,
            ]);

        return response()->json($posts);
    }

    public function ammunition(Request $request, Post $post)
    {
        $this->assertVisibleArmerillo($request, $post);

        $rows = $post->ammunitionStocks()
            ->with(['brand:id,name', 'caliber:id,name'])
            ->orderBy('brand_id')
            ->get()
            ->map(fn ($stock) => [
                'id' => $stock->id,
                'brand' => $stock->brand?->name,
                'caliber' => $stock->caliber?->name,
                'lot' => $stock->lot,
                'quantity' => $stock->quantity,
            ]);

        return response()->json($rows);
    }

    public function providers(Request $request, Post $post)
    {
        $this->assertVisibleArmerillo($request, $post);

        $rows = $post->providerStocks()
            ->where('quantity', '>', 0)
            ->with('brand:id,name')
            ->orderBy('weapon_type')
            ->orderBy('brand_id')
            ->get()
            ->map(fn ($stock) => [
                'id' => $stock->id,
                'brand' => $stock->brand?->name,
                'weapon_type' => $stock->weapon_type,
                'quantity' => (int) $stock->quantity,
            ]);

        return response()->json($rows);
    }

    private function assertVisibleArmerillo(Request $request, Post $post): void
    {
        abort_unless($post->custody_role === PostCustodyRole::ARMERILLO && $post->archived_at === null, 404);
        $user = $request->user();
        abort_unless($this->custody->isArmerilloVisibleTo($user, $post), 403);
    }

    private function armerillo(int $postId): Post
    {
        return Post::query()->findOrFail($postId);
    }
}
