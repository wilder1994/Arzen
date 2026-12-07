<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeaponTransfer extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'weapon_id',
        'from_user_id',
        'to_user_id',
        'requested_by',
        'accepted_by',
        'from_client_id',
        'new_client_id',
        'status',
        'requested_at',
        'answered_at',
        'note',
        'ammo_count',
        'provider_count',
        'provider_origin_post_id',
        'for_maintenance',
        'destination_post_id',
        'destination_worker_id',
        'answered_by',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'answered_at' => 'datetime',
        'for_maintenance' => 'boolean',
    ];

    public function weapon()
    {
        return $this->belongsTo(Weapon::class);
    }

    public function fromUser()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser()
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function acceptedBy()
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    public function newClient()
    {
        return $this->belongsTo(Client::class, 'new_client_id');
    }

    public function fromClient()
    {
        return $this->belongsTo(Client::class, 'from_client_id');
    }

    public function ammunitions()
    {
        return $this->hasMany(WeaponTransferAmmunition::class);
    }

    public function providerOriginPost()
    {
        return $this->belongsTo(Post::class, 'provider_origin_post_id');
    }

    public function destinationPost()
    {
        return $this->belongsTo(Post::class, 'destination_post_id');
    }

    public function destinationWorker()
    {
        return $this->belongsTo(Worker::class, 'destination_worker_id');
    }

    public function answeredBy()
    {
        return $this->belongsTo(User::class, 'answered_by');
    }

    /**
     * Munición o proveedores de caja (sin arma) solo pueden guardarse en un armerillo del destinatario.
     */
    public function requiresArmerilloDestination(): bool
    {
        if ($this->weapon_id !== null) {
            return false;
        }

        return (int) ($this->provider_count ?? 0) > 0
            || $this->ammunitions->contains(
                fn (WeaponTransferAmmunition $row): bool => $row->weapon_ammunition_line_id === null
                    && $row->status === WeaponTransferAmmunition::STATUS_RESERVED
            );
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_ACCEPTED => __('Aceptada'),
            self::STATUS_REJECTED => __('Rechazada'),
            self::STATUS_CANCELLED => __('Cancelada'),
            default => __('Pendiente'),
        };
    }

    public function statusDotClass(): string
    {
        return match ($this->status) {
            self::STATUS_ACCEPTED => 'pf-dot--ok',
            self::STATUS_REJECTED => 'pf-dot--lock',
            self::STATUS_PENDING => 'pf-dot--accent',
            default => '',
        };
    }

    public function isForMaintenance(): bool
    {
        return (bool) $this->for_maintenance;
    }
}

