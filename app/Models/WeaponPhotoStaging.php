<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeaponPhotoStaging extends Model
{
    protected $table = 'weapon_photo_staging';

    protected $fillable = [
        'user_id',
        'weapon_id',
        'description',
        'file_id',
        'accepted_at',
        'accepted_by',
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
    ];

    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('accepted_at');
    }

    public function scopeAccepted(Builder $query): Builder
    {
        return $query->whereNotNull('accepted_at');
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function fieldUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function weapon(): BelongsTo
    {
        return $this->belongsTo(Weapon::class);
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }
}