<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class WeaponChanged extends DomainBroadcastEvent implements ShouldBroadcastNow
{
    public function __construct(string $action, int|string $entityId, array $relatedIds = [])
    {
        parent::__construct($action, $entityId, $relatedIds, 'weapons');
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('weapons.updates')];
    }
}
