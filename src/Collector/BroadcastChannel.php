<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Cake\Collection\CollectionInterface;
use Crustum\Broadcasting\Broadcaster\BaseBroadcaster;
use Crustum\Broadcasting\Broadcaster\BroadcasterInterface;
use Crustum\Scrutator\Component\BroadcastChannel as BroadcastChannelComponent;
use Crustum\Scrutator\Support\Ignores;

/**
 * Broadcast channel collector.
 *
 * Reads the registered channels off the broadcaster engine. Channel resolvers
 * given as class names that point at marked classes are left out; everything
 * else becomes a channel component carrying its name and resolver.
 */
class BroadcastChannel extends Collector
{
    /**
     * Broadcaster engine holding the registered channels.
     *
     * @var \Crustum\Broadcasting\Broadcaster\BroadcasterInterface Broadcaster engine
     */
    protected BroadcasterInterface $broadcaster;

    /**
     * @param \Crustum\Broadcasting\Broadcaster\BroadcasterInterface $broadcaster Broadcaster engine to read channels from
     */
    public function __construct(BroadcasterInterface $broadcaster)
    {
        $this->broadcaster = $broadcaster;
    }

    /**
     * Collect broadcast channel components from the broadcaster engine.
     *
     * The channel registry lives on the abstract broadcaster rather than the
     * contract, so an engine that only implements the contract contributes
     * no channels.
     *
     * @return \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\BroadcastChannel> Collected channel components
     */
    public function collect(): CollectionInterface
    {
        $channels = $this->broadcaster instanceof BaseBroadcaster
            ? $this->broadcaster->getRegisteredChannels()
            : [];

        /** @var \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\BroadcastChannel> $components */
        $components = collection($channels)
            ->filter(fn(mixed $channel): bool => !is_string($channel) || !Ignores::markedClass($channel))
            ->map(fn(mixed $channel, string|int $name): BroadcastChannelComponent => new BroadcastChannelComponent((string)$name, $channel))
            ->values();

        return collection($components->toList());
    }
}
