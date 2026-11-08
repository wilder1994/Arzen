<?php

namespace App\Http\Controllers;

use App\Models\AmmunitionStock;
use App\Models\Installation;
use App\Models\Post;
use App\Services\AmmunitionStockService;
use App\Support\PostCustodyRole;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArmerilloAmmunitionController extends Controller
{
    public function __construct(private readonly AmmunitionStockService $stock)
    {
    }

    public function store(Request $request, Installation $installation, Post $post)
    {
        $this->authorizePost($request, $installation, $post);

        $data = $request->validate([
            'brand_id' => ['required', 'integer', Rule::exists('weapon_brands', 'id')->where('kind', 'ammunition')],
            'caliber_id' => ['required', 'integer', Rule::exists('weapon_calibers', 'id')->where('kind', 'ammunition')],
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

    private function authorizePost(Request $request, Installation $installation, Post $post): void
    {
        $this->authorize('update', $installation->client);
        abort_unless((int) $post->installation_id === (int) $installation->id, 404);
        abort_unless($post->custody_role === PostCustodyRole::ARMERILLO, 404);
    }
}
