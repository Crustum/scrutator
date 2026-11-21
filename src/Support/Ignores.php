<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Support;

use Cake\Core\Configure;
use Crustum\Investigator\Analyzed\IgnoreMarker;
use Crustum\Investigator\Support\Markers;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionMethod;
use ReflectionProperty;
use Throwable;

/**
 * Ignore-marker reads for scanned declarations.
 *
 * Marker storage lives in the investigator; condition values are read from
 * Cake configuration and zero-argument callables run directly.
 */
class Ignores
{
    /**
     * Whether a declaration should be left out right now. Used for the things
     * found by reflection rather than by reading the file, such as a route's
     * controller method or an enum case.
     *
     * @param object $reflection Declaration
     * @return bool
     */
    public static function marked(object $reflection): bool
    {
        return static::marker($reflection)?->hides() ?? false;
    }

    /**
     * Read the marker off a declaration.
     *
     * @param object $reflection Declaration
     * @return \Crustum\Investigator\Analyzed\IgnoreMarker|null
     */
    public static function marker(object $reflection): ?IgnoreMarker
    {
        if (
            !$reflection instanceof ReflectionClass
            && !$reflection instanceof ReflectionClassConstant
            && !$reflection instanceof ReflectionMethod
            && !$reflection instanceof ReflectionProperty
        ) {
            return null;
        }

        return Markers::fromReflection($reflection);
    }

    /**
     * Whether a class declaration should be left out.
     *
     * @param class-string|string $class Class name
     * @return bool
     */
    public static function markedClass(string $class): bool
    {
        return class_exists($class) && static::marked(new ReflectionClass($class));
    }

    /**
     * Resolve a marker condition: a config key or a [class, method] callable.
     * Anything else keeps the declaration hidden.
     *
     * @param array<array-key, mixed>|string $condition Config key or [class, method] callable
     * @return bool
     */
    public static function evaluate(string|array $condition): bool
    {
        if (is_string($condition)) {
            return (bool)Configure::read($condition, false);
        }

        if (count($condition) !== 2) {
            return false;
        }

        [$class, $method] = $condition;

        if (!is_string($class) || !is_string($method) || !method_exists($class, $method)) {
            return false;
        }

        try {
            return (bool)$class::$method();
        } catch (Throwable) {
            return false;
        }
    }
}
