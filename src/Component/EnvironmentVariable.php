<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

/**
 * Environment variable with its resolved value.
 */
class EnvironmentVariable
{
    /**
     * @param string $key Variable name
     * @param mixed $value Resolved value
     */
    public function __construct(
        public readonly string $key,
        public readonly mixed $value,
    ) {
    }
}
