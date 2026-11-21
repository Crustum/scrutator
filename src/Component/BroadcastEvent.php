<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

use Crustum\Investigator\Type\Contract\Type;
use Crustum\Scrutator\Trait\HasFilePathTrait;

/**
 * Broadcast event with its payload type.
 */
class BroadcastEvent
{
    use HasFilePathTrait;

    /**
     * @param string $name Event name
     * @param class-string $className Event class name
     * @param \Crustum\Investigator\Type\Contract\Type $data Payload type
     */
    public function __construct(
        public readonly string $name,
        public readonly string $className,
        public readonly Type $data,
    ) {
    }
}
