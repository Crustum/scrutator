<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Validation;

/**
 * Validation rule with its parameters.
 */
class Rule
{
    /**
     * @param array{0: mixed, 1: array<array-key, mixed>} $rule Rule definition
     */
    public function __construct(
        protected array $rule,
    ) {
    }

    /**
     * Read the rule identifier.
     *
     * @return mixed
     */
    public function rule(): mixed
    {
        return $this->rule[0];
    }

    /**
     * Read the rule parameters.
     *
     * @return array<array-key, mixed>
     */
    public function getParams(): array
    {
        return $this->rule[1];
    }

    /**
     * Whether the rule matches an identifier.
     *
     * @param string $id Identifier
     * @return bool
     */
    public function is(string $id): bool
    {
        return $this->rule() === $id;
    }

    /**
     * Whether the rule validates an enum.
     *
     * @return bool
     */
    public function isEnum(): bool
    {
        return $this->rule() instanceof EnumRule;
    }

    /**
     * Whether the rule carries parameters.
     *
     * @return bool
     */
    public function hasParams(): bool
    {
        return $this->getParams() !== [];
    }
}
