<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmmunitionStock extends Model
{
    protected $fillable = [
        'post_id',
        'brand_id',
        'caliber_id',
        'lot',
        'quantity',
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
}
