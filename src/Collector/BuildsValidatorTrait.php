<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Crustum\Scrutator\Validation\EnumRule;
use Crustum\Scrutator\Validation\Rule;
use UnitEnum;

/**
 * Shared validator mapping for form and table collectors.
 */
trait BuildsValidatorTrait
{
    /**
     * Map raw rule pairs to rule components.
     *
     * @param array<string, mixed> $fields Rules by field
     * @return array<string, list<\Crustum\Scrutator\Validation\Rule>>
     */
    protected function mapped(array $fields): array
    {
        /** @var array<string, list<\Crustum\Scrutator\Validation\Rule>> $rules */
        $rules = collection($fields)
            ->filter(static fn(mixed $fieldRules): bool => is_array($fieldRules))
            ->map(fn(mixed $fieldRules): array => $this->mappedField($fieldRules))
            ->toArray();

        return $rules;
    }

    /**
     * Map one field's raw rule pairs to rule components.
     *
     * @param array<array-key, mixed> $fieldRules Raw rule pairs
     * @return list<\Crustum\Scrutator\Validation\Rule> Rule components
     */
    protected function mappedField(array $fieldRules): array
    {
        /** @var list<\Crustum\Scrutator\Validation\Rule> $mapped */
        $mapped = collection(array_values($fieldRules))
            ->filter(
                static fn(mixed $rule): bool => is_array($rule)
                    && array_key_exists(0, $rule)
                    && array_key_exists(1, $rule)
                    && is_array($rule[1]),
            )
            ->map(fn(array $rule): Rule => $this->mappedRule($rule[0], $rule[1]))
            ->toList();

        return $mapped;
    }

    /**
     * Map one raw rule pair to a rule component.
     *
     * Rules naming an enum class wrap it in an enum marker so downstream
     * converters can reference the shared enum type.
     *
     * @param mixed $name Rule identifier
     * @param array<array-key, mixed> $params Rule parameters
     * @return \Crustum\Scrutator\Validation\Rule Rule component
     */
    protected function mappedRule(mixed $name, array $params): Rule
    {
        if (
            is_string($name)
            && strtolower($name) === 'enum'
            && isset($params[0])
            && is_string($params[0])
            && is_a($params[0], UnitEnum::class, true)
        ) {
            return new Rule([new EnumRule($params[0]), []]);
        }

        return new Rule([$name, $params]);
    }
}
