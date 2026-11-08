<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    public const TYPE_ARMERO = 'armero';

    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'type',
        'name',
        'nit',
        'contact_name',
        'phone',
        'email',
        'address',
        'neighborhood',
        'city',
        'department',
        'latitude',
        'longitude',
        'archived_at',
    ];

    protected $casts = [
        'archived_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function responsables(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'supplier_user')->withTimestamps();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(SupplierMovement::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function typeLabel(): string
    {
        return $this->type === self::TYPE_ARMERO ? __('Armero') : __('Otro');
    }
}
