<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class UserChanged extends DomainBroadcastEvent implements ShouldBroadcastNow
{
    public function __construct(string $action, int|string $entityId, array $relatedIds = [])
    {
        parent::__construct($action, $entityId, $relatedIds, 'users');
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('users.updates')];
    }
}
