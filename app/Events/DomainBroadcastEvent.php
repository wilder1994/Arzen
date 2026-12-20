<?php

namespace App\Events;

use App\Support\Realtime;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Queue\SerializesModels;

abstract class DomainBroadcastEvent
{
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public string $action,
        public int|string $entityId,
        public array $relatedIds = [],
        public string $module = 'weapons',
    ) {}

    abstract public function broadcastOn(): array;

    public function broadcastWhen(): bool
    {
        return Realtime::available();
    }

    public function broadcastAs(): string
    {
        return class_basename(static::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'event' => class_basename($this),
            'action' => $this->action,
            'entity_id' => $this->entityId,
            'related_ids' => $this->relatedIds ?? [],
            'module' => $this->module,
            'performed_by' => \App\Models\User::actorLabelFor(auth()->user()),
            'timestamp' => now()->toDateTimeString(),
        ];
    }
}
