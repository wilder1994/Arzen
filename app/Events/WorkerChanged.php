<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class WorkerChanged extends DomainBroadcastEvent implements ShouldBroadcast
{
    public function __construct(string $action, int|string $entityId, array $relatedIds = [])
    {
        parent::__construct($action, $entityId, $relatedIds, 'workers');
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('workers.updates')];
    }

}
