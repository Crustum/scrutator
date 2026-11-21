<?php
declare(strict_types=1);

namespace TestApp\Event;

use Crustum\Broadcasting\Channel\Channel;
use Crustum\Broadcasting\Event\BroadcastableInterface;

/**
 * Order shipped broadcast event scan target.
 */
class OrderShipped implements BroadcastableInterface
{
    /**
     * @param string $name Event name override
     */
    public function __construct(protected string $name)
    {
    }

    /**
     * Get the event name for broadcasting.
     *
     * @return string
     */
    public function broadcastEvent(): string
    {
        return $this->name;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Crustum\Broadcasting\Channel\Channel|array<\Crustum\Broadcasting\Channel\Channel>
     */
    public function broadcastChannel(): Channel|array
    {
        return [new Channel('orders')];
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
    public function broadcastData(): ?array
    {
        return null;
    }
}
