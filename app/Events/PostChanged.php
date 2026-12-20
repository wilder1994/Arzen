<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class PostChanged extends DomainBroadcastEvent implements ShouldBroadcast
{
    public function __construct(string $action, int|string $entityId, array $relatedIds = [])
    {
        parent::__construct($action, $entityId, $relatedIds, 'posts');
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('posts.updates')];
    }

}
