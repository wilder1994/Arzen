<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmmunitionMovement extends Model
{
    protected $fillable = [
        'post_id',
        'direction',
        'reason',
        'brand_id',
        'caliber_id',
        'lot',
        'quantity',
        'observation',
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

    public function caliber(): BelongsTo
    {
        return $this->belongsTo(WeaponCaliber::class, 'caliber_id');
    }

    public function weapon(): BelongsTo
    {
        return $this->belongsTo(Weapon::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
