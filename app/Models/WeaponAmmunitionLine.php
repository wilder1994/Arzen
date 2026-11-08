<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeaponAmmunitionLine extends Model
{
    protected $fillable = [
        'weapon_id',
        'post_id',
        'brand_id',
        'caliber_id',
        'lot',
        'quantity',
        'is_active',
        'user_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function weapon(): BelongsTo
    {
        return $this->belongsTo(Weapon::class);
    }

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
}
