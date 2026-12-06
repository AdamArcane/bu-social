<?php

declare(strict_types=1);

namespace Coven\Social\Live;

use Illuminate\Broadcasting\InteractsWithBroadcasting;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * "Something changed for you." It carries a kind and at most an id, never content: the page then
 * asks the server, which applies the usual permission, block and mute rules before showing anything.
 */
final class Nudge implements ShouldBroadcastNow
{
    use InteractsWithBroadcasting;

    /** @param  list<string>  $profileIds */
    public function __construct(public array $profileIds, public string $type, public ?string $subject = null)
    {
        $this->broadcastVia(Nudger::CONNECTION);
    }

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return array_map(fn (string $id): PrivateChannel => new PrivateChannel(Nudger::channel($id)), $this->profileIds);
    }

    public function broadcastAs(): string
    {
        return 'nudge';
    }

    /** @return array{type: string, id?: string} */
    public function broadcastWith(): array
    {
        return $this->subject === null ? ['type' => $this->type] : ['type' => $this->type, 'id' => $this->subject];
    }
}
