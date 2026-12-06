<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeaponProviderLine extends Model
{
    protected $fillable = [
        'weapon_id',
        'brand_id',
        'weapon_type',
        'origin_post_id',
        'quantity',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function weapon(): BelongsTo
    {
        return $this->belongsTo(Weapon::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(WeaponBrand::class, 'brand_id');
    }

    public function originPost(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'origin_post_id');
    }
}
