<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

/**
 * Broadcast channel with its resolver.
 */
class BroadcastChannel
{
    /**
     * @param string $name Channel name
     * @param mixed $resolvesTo Channel resolver
     */
    public function __construct(
        public readonly string $name,
        public readonly mixed $resolvesTo,
    ) {
    }
}
