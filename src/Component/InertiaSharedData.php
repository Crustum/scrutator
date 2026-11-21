<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

use Crustum\Investigator\Type\ArrayType;

/**
 * Inertia shared data shape.
 */
class InertiaSharedData
{
    /**
     * @param \Crustum\Investigator\Type\ArrayType $data Shared data
     * @param bool $withAllErrors Whether all errors are shared
     */
    public function __construct(
        public readonly ArrayType $data,
        public readonly bool $withAllErrors = false,
    ) {
    }
}
