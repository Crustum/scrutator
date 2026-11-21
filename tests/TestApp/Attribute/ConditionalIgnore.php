<?php
declare(strict_types=1);

namespace TestApp\Attribute;

use Attribute;
use Crustum\Investigator\Contract\ConditionallyIgnored;

/**
 * Marks a declaration to leave out while a condition passes.
 */
#[Attribute(Attribute::TARGET_ALL)]
class ConditionalIgnore implements ConditionallyIgnored
{
    /**
     * @param string|array|null $unless Keep the declaration while this passes
     * @param string|array|null $when Leave the declaration out while this passes
     */
    public function __construct(
        public readonly string|array|null $unless = null,
        public readonly string|array|null $when = null,
    ) {
    }

    /**
     * Keep the declaration while this passes.
     *
     * @return string|array|null
     */
    public function unless(): string|array|null
    {
        return $this->unless;
    }

    /**
     * Leave the declaration out while this passes.
     *
     * @return string|array|null
     */
    public function when(): string|array|null
    {
        return $this->when;
    }
}
