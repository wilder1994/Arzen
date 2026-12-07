<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderMovement extends Model
{
    protected $fillable = [
        'post_id',
        'direction',
        'reason',
        'brand_id',
        'weapon_type',
        'quantity',
        'weapon_id',
        'weapon_transfer_id',
        'user_id',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(WeaponBrand::class, 'brand_id');
    }

    public function weapon(): BelongsTo
    {
        return $this->belongsTo(Weapon::class);
    }

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(WeaponTransfer::class, 'weapon_transfer_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
