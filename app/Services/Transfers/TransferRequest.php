<?php

declare(strict_types=1);

namespace App\Services\Transfers;

use App\Models\User;
use App\Models\Weapon;
use Illuminate\Support\Collection;

/**
 * Datos ya validados de un envío de armas, munición y proveedores.
 */
final class TransferRequest
{
    /**
     * @param  Collection<int, Weapon>  $weapons
     * @param  array<int, int>|null  $ammoQuantities  cantidad por línea de munición; null envía todo
     * @param  array<int, int>  $providerQuantities  cantidad de proveedores por arma
     * @param  list<array{stock_id: int|string, quantity: int|string}>  $stockLines
     * @param  list<array{post_id: int|string, quantity: int|string}>  $providerStocks
     */
    public function __construct(
        public readonly User $requester,
        public readonly User $recipient,
        public readonly Collection $weapons,
        public readonly ?string $note,
        public readonly bool $sendAmmo,
        public readonly bool $sendProvider,
        public readonly ?array $ammoQuantities,
        public readonly array $providerQuantities,
        public readonly bool $providersExplicit,
        public readonly array $stockLines,
        public readonly array $providerStocks,
    ) {
    }
}
