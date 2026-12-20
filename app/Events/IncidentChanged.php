<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class IncidentChanged extends DomainBroadcastEvent implements ShouldBroadcast
{
    public function __construct(string $action, int|string $entityId, array $relatedIds = [])
    {
        parent::__construct($action, $entityId, $relatedIds, 'incidents');
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('incidents.updates')];
    }

}
