<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeaponTransferAmmunition extends Model
{
    public const STATUS_RESERVED = 'reserved';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_RETURNED = 'returned';

    protected $fillable = [
        'weapon_transfer_id',
        'weapon_ammunition_line_id',
        'origin_post_id',
        'brand_id',
        'caliber_id',
        'lot',
        'quantity',
        'returned_quantity',
        'status',
    ];

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(WeaponTransfer::class, 'weapon_transfer_id');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(WeaponAmmunitionLine::class, 'weapon_ammunition_line_id');
    }

    public function originPost(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'origin_post_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(WeaponBrand::class, 'brand_id');
    }

    public function caliber(): BelongsTo
    {
        return $this->belongsTo(WeaponCaliber::class, 'caliber_id');
    }
}
