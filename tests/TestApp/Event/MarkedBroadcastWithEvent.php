<?php
declare(strict_types=1);

namespace TestApp\Event;

use Crustum\Broadcasting\Channel\Channel;
use Crustum\Broadcasting\Event\BroadcastableInterface;
use TestApp\Attribute\Ignore;

/**
 * Broadcast event with an ignored data payload.
 */
class MarkedBroadcastWithEvent implements BroadcastableInterface
{
    /**
     * Kept payload value.
     *
     * @var string
     */
    public string $keptProperty = 'value';

    /**
     * Get the event name for broadcasting.
     *
     * @return string
     */
    public function broadcastEvent(): string
    {
        return static::class;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Crustum\Broadcasting\Channel\Channel|array<\Crustum\Broadcasting\Channel\Channel>
     */
    public function broadcastChannel(): Channel|array
    {
        return [];
    }

    /**
     * Get the socket ID to exclude from receiving the event.
     *
     * @return string|null
     */
    public function broadcastSocket(): ?string
    {
        return null;
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>|null
     */
    #[Ignore]
    public function broadcastData(): ?array
    {
        return [
            'secret' => 'value',
        ];
    }
}
