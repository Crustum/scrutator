<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Support;

use BackedEnum;
use JsonSerializable;
use ReflectionEnum;
use ReflectionMethod;
use ReflectionNamedType;
use Stringable;
use Throwable;

/**
 * Enum metadata resolution for scanned enums.
 *
 * Shapes without a Cake equivalent fall back to duck typing: anything with a
 * `toArray` method serializes through it, keeping plain value objects working.
 */
class EnumMeta
{
    /**
     * Maximum normalization depth.
     *
     * @var int
     */
    protected const MAX_DEPTH = 10;

    /**
     * Resolve the value of every no-argument method for every case.
     *
     * The returned array is keyed by case name, then by method name. A method
     * that throws or returns something we cannot represent is left out for that
     * case alone, so methods that only cover some of the cases still make it
     * through.
     *
     * @param class-string<\UnitEnum> $enum Enum class name
     * @param list<string> $cases Names of the cases to resolve; the rest are left alone
     * @return array<string, array<string, mixed>>
     */
    public static function resolve(string $enum, array $cases): array
    {
        $methods = static::eligibleMethods($enum);

        if ($methods === [] || $cases === []) {
            return [];
        }

        $resolved = [];

        foreach ($enum::cases() as $case) {
            if (!in_array($case->name, $cases, true)) {
                continue;
            }

            foreach ($methods as $method) {
                try {
                    $value = static::normalize($case->{$method}());
                } catch (Throwable) {
                    continue;
                }

                $resolved[$case->name][$method] = $value;
            }
        }

        return $resolved;
    }

    /**
     * Method names eligible for metadata resolution.
     *
     * @param class-string<\UnitEnum> $enum Enum class name
     * @return list<string>
     */
    protected static function eligibleMethods(string $enum): array
    {
        $reflection = new ReflectionEnum($enum);
        $traits = $reflection->getTraitNames();

        /** @var \Cake\Collection\CollectionInterface<int, string> $names */
        $names = collection($reflection->getMethods(ReflectionMethod::IS_PUBLIC))
            ->reject(
                static fn(ReflectionMethod $method): bool => $method->isStatic()
                    || ($method->getDeclaringClass()->getName() !== $reflection->getName()
                        && !in_array($method->getDeclaringClass()->getName(), $traits, true))
                    || str_starts_with($method->getName(), '__')
                    || $method->getNumberOfRequiredParameters() > 0
                    || $method->isGenerator()
                    || static::returnsNothing($method)
                    || Ignores::marked($method),
            )
            ->map(static fn(ReflectionMethod $method): string => $method->getName());

        return array_values($names->toList());
    }

    /**
     * Whether a method returns nothing.
     *
     * @param \ReflectionMethod $method Method
     * @return bool
     */
    protected static function returnsNothing(ReflectionMethod $method): bool
    {
        $type = $method->getReturnType();

        return $type instanceof ReflectionNamedType
            && in_array(strtolower($type->getName()), ['void', 'never'], true);
    }

    /**
     * Normalize a metadata value to a representable shape.
     *
     * @param mixed $value Value
     * @param int $depth Current depth
     * @return mixed
     */
    protected static function normalize(mixed $value, int $depth = 0): mixed
    {
        if ($depth > static::MAX_DEPTH) {
            throw new UnsupportedEnumMetaValue();
        }

        if ($value === null || is_bool($value) || is_int($value) || is_string($value)) {
            return $value;
        }

        if (is_float($value)) {
            if (!is_finite($value)) {
                throw new UnsupportedEnumMetaValue();
            }

            return $value;
        }

        if (is_array($value)) {
            return array_map(fn($item): mixed => static::normalize($item, $depth + 1), $value);
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof JsonSerializable) {
            return static::normalize($value->jsonSerialize(), $depth + 1);
        }

        if (is_object($value) && method_exists($value, 'toArray')) {
            return static::normalize($value->toArray(), $depth + 1);
        }

        if ($value instanceof Stringable) {
            return (string)$value;
        }

        throw new UnsupportedEnumMetaValue();
    }
}
