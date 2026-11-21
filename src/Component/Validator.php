<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

/**
 * Validator with its rules.
 */
class Validator
{
    /**
     * @param array<string, list<\Crustum\Scrutator\Validation\Rule>> $rules Rules by field
     */
    public function __construct(
        public readonly array $rules,
    ) {
    }
}
