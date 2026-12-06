<?php

namespace App\Http\Controllers;

use App\Models\AmmunitionStock;
use App\Models\Installation;
use App\Models\Post;
use App\Models\ProviderStock;
use App\Services\AmmunitionStockService;
use App\Services\ProviderStockService;
use App\Support\PostCustodyRole;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArmerilloAmmunitionController extends Controller
{
    private const WEAPON_TYPES = [
        'Escopeta',
        'Pistola',
        "Revólver",
        'Subametralladora',
    ];

    public function __construct(
        private readonly AmmunitionStockService $stock,
        private readonly ProviderStockService $providers,
    ) {
    }

    public function store(Request $request, Installation $installation, Post $post)
    {
        $this->authorizePost($request, $installation, $post);

        $data = $request->validate([
            'brand_id' => ['required', 'integer', Rule::exists('weapon_brands', 'id')->where('is_active', true)],
            'caliber_id' => ['required', 'integer', Rule::exists('weapon_calibers', 'id')->where('is_active', true)],
            'lot' => ['nullable', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $this->stock->receive($post, (int) $data['brand_id'], (int) $data['caliber_id'], $data['lot'] ?? '', (int) $data['quantity'], $request->user());

        return redirect()
            ->route('installations.edit', $installation)
            ->withFragment('armerillo-'.$post->id)
            ->with('status', __('Munición registrada en el armerillo.'));
    }

    public function writeOff(Request $request, Installation $installation, Post $post, AmmunitionStock $stock)
    {
        $this->authorizePost($request, $installation, $post);
        abort_unless((int) $stock->post_id === (int) $post->id, 404);

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'observation' => ['required', 'string', 'max:1000'],
        ]);

        $this->stock->writeOff($post, $stock, (int) $data['quantity'], $data['observation'], $request->user());

        return redirect()
            ->route('installations.edit', $installation)
            ->withFragment('armerillo-'.$post->id)
            ->with('status', __('Munición dada de baja.'));
    }

    public function storeProviders(Request $request, Installation $installation, Post $post)
    {
        $this->authorizePost($request, $installation, $post);

        $data = $request->validate([
            'brand_id' => ['required', 'integer', Rule::exists('weapon_brands', 'id')->where('is_active', true)],
            'weapon_type' => ['required', 'string', Rule::in(self::WEAPON_TYPES)],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $this->providers->receive($post, (int) $data['brand_id'], $data['weapon_type'], (int) $data['quantity'], $request->user());

        return redirect()
            ->route('installations.edit', $installation)
            ->withFragment('armerillo-'.$post->id)
            ->with('status', __('Proveedores registrados en el armerillo.'));
    }

    public function writeOffProviders(Request $request, Installation $installation, Post $post)
    {
        $this->authorizePost($request, $installation, $post);

        $data = $request->validate([
            'stock_id' => ['required', 'integer', 'exists:provider_stocks,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $stock = ProviderStock::query()->findOrFail((int) $data['stock_id']);
        abort_unless((int) $stock->post_id === (int) $post->id, 404);

        $this->providers->take($post, (int) $stock->brand_id, (string) $stock->weapon_type, (int) $data['quantity'], $request->user());

        return redirect()
            ->route('installations.edit', $installation)
            ->withFragment('armerillo-'.$post->id)
            ->with('status', __('Proveedores dados de baja del armerillo.'));
    }

    private function authorizePost(Request $request, Installation $installation, Post $post): void
    {
        $this->authorize('view', $installation->client);
        abort_unless((int) $post->installation_id === (int) $installation->id, 404);
        abort_unless($post->custody_role === PostCustodyRole::ARMERILLO, 404);

        $user = $request->user();
        abort_unless(
            $user && ($user->isAdmin() || $user->clients()->whereKey($installation->client_id)->exists()),
            403
        );
    }
}
