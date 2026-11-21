<?php
declare(strict_types=1);

namespace TestApp\Event;

use Crustum\Broadcasting\Channel\Channel;
use Crustum\Broadcasting\Channel\PrivateChannel;
use Crustum\Broadcasting\Event\BroadcastableInterface;
use TestApp\Model\Entity\Post;

/**
 * Post created broadcast event scan target.
 */
class PostCreated implements BroadcastableInterface
{
    /**
     * @param \TestApp\Model\Entity\Post $post Created post
     */
    public function __construct(protected Post $post)
    {
    }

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
        return [
            new Channel('posts'),
            new PrivateChannel('users.' . $this->post->user_id),
        ];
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
        return [
            'post' => $this->post->toArray(),
        ];
    }
}
