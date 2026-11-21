<?php
declare(strict_types=1);

namespace TestApp\Enum\Trait;

/**
 * Shared topic helper for metadata resolution.
 */
trait HasTopicTrait
{
    /**
     * Topic name for the case value.
     *
     * @return string
     */
    public function topic(): string
    {
        return 'topic-' . $this->value;
    }
}
