<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

/**
 * Inertia page response shape.
 */
class InertiaResponse
{
    /**
     * @param string $component Component name
     * @param array<string, \Crustum\Investigator\Type\Contract\Type> $data Props
     */
    public function __construct(
        public readonly string $component,
        public readonly array $data,
    ) {
    }
}
