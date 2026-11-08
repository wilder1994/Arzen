<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Supplier;
use App\Models\Weapon;
use App\Support\PostCustodyRole;
use App\Services\WeaponCustodyService;
use Illuminate\Http\Request;
use RuntimeException;

class WeaponCustodyController extends Controller
{
    public function __construct(
        private readonly WeaponCustodyService $custody,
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
            'post_id' => ['required', 'integer', 'exists:posts,id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->custody->moveToParaMantenimiento($weapon, $request->user(), $this->armerillo($data['post_id']), $data['reason'] ?? null);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['custody' => $exception->getMessage()]);
        }

        return redirect()
            ->route('weapons.show', $weapon)
            ->with('status', __('Arma marcada en el armerillo para mantenimiento.'));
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

        $posts = Post::query()
            ->active()
            ->where('custody_role', PostCustodyRole::ARMERILLO)
            ->when(! $user->isAdmin(), fn ($query) => $query->whereIn('client_id', $user->clients()->pluck('clients.id')))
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
            ]);

        return response()->json($posts);
    }

    public function ammunition(Request $request, Post $post)
    {
        abort_unless($post->custody_role === PostCustodyRole::ARMERILLO && $post->archived_at === null, 404);
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->clients()->whereKey($post->client_id)->exists(), 403);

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

    private function armerillo(int $postId): Post
    {
        return Post::query()->findOrFail($postId);
    }
}
