<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Validation;

/**
 * Enum validation rule marker.
 *
 * Cake-side equivalent of the framework enum rule object: carries the enum
 * being validated so collectors can recognize enum rules.
 */
class EnumRule
{
    /**
     * @param class-string<\UnitEnum> $enum Enum class name
     */
    public function __construct(
        public readonly string $enum,
    ) {
    }
}
