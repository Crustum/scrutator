<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Crustum\Investigator\Analyzer\ArrayableResolver;
use Crustum\Investigator\Result\VariableState;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\CallableType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;
use Crustum\Investigator\Type\UnionType;
use Crustum\Scrutator\Component\InertiaResponse;

/**
 * Inertia component registry.
 *
 * Components accumulate across the analyzed routes: a prop seen in only some
 * renders becomes optional, and a prop with different types across renders
 * becomes their union.
 */
class InertiaComponents
{
    /**
     * @var array<string, array<string, \Crustum\Investigator\Type\Contract\Type>>
     */
    protected static array $components = [];

    /**
     * @param string $component Component name
     * @param \Crustum\Investigator\Type\Contract\Type $data Component data
     * @param \Crustum\Investigator\Analyzer\ArrayableResolver|null $resolver Arrayable resolver
     * @return void
     */
    public static function addComponent(
        string $component,
        TypeContract $data,
        ?ArrayableResolver $resolver = null,
    ): void {
        if ($data instanceof UnionType) {
            foreach ($data->types as $type) {
                self::addComponent($component, $type, $resolver);
            }

            return;
        }

        if (!$data instanceof ArrayType && !$data instanceof ArrayShapeType) {
            return;
        }

        if ($data instanceof ArrayShapeType) {
            $data = new ArrayType([]);
        }

        self::$components[$component] = self::mergeComponentData(
            $component,
            self::getComponentData($component),
            $data,
            $resolver,
        );
    }

    /**
     * @param string $component Component name
     * @return \Crustum\Scrutator\Component\InertiaResponse
     */
    public static function getComponent(string $component): InertiaResponse
    {
        return new InertiaResponse($component, self::getComponentData($component));
    }

    /**
     * @param string $component Component name
     * @return array<string, \Crustum\Investigator\Type\Contract\Type>
     */
    protected static function getComponentData(string $component): array
    {
        return self::$components[$component] ?? [];
    }

    /**
     * @param string $component Component name
     * @return bool
     */
    protected static function hasComponent(string $component): bool
    {
        return isset(self::$components[$component]);
    }

    /**
     * @param string $component Component name
     * @param array<string, \Crustum\Investigator\Type\Contract\Type> $existingData Existing data
     * @param \Crustum\Investigator\Type\ArrayType $data New data
     * @param \Crustum\Investigator\Analyzer\ArrayableResolver|null $resolver Arrayable resolver
     * @return array<string, \Crustum\Investigator\Type\Contract\Type>
     */
    protected static function mergeComponentData(
        string $component,
        array $existingData,
        ArrayType $data,
        ?ArrayableResolver $resolver = null,
    ): array {
        if (!self::hasComponent($component)) {
            return $data->value;
        }

        $same = array_intersect($data->keys(), array_keys($existingData));

        foreach ($existingData as $key => $value) {
            if (!in_array($key, $same, true)) {
                $value->optional();
            }
        }

        foreach ($data->value as $key => $value) {
            if ($value instanceof VariableState) {
                $value = $value->type();
            }

            $resolved = $value instanceof ClassType && $resolver instanceof ArrayableResolver
                ? $resolver->resolve($value)
                : null;

            if ($resolved instanceof TypeContract) {
                $value = $resolved;
            }

            if (in_array($key, $same, true)) {
                if ($value::class !== $existingData[$key]::class) {
                    $value1 = $value instanceof UnionType ? $value->types : [$value];
                    $value2 = $existingData[$key] instanceof UnionType ? $existingData[$key]->types : [$existingData[$key]];
                    $existingData[$key] = Type::union(...$value1, ...$value2);
                }
            } else {
                $value->optional();
                $existingData[$key] = $value;
            }

            if ($value instanceof ArrayType && ($existingData[$key] ?? null) instanceof ArrayType) {
                $newValue = self::mergeComponentData(
                    $component,
                    $existingData[$key]->value,
                    $value,
                    $resolver,
                );

                $existingData[$key] = (new ArrayType($newValue))->optional($value->isOptional());
            }

            if ($value instanceof CallableType) {
                $existingData[$key] = $value->returnType;
            }
        }

        return $existingData;
    }
}
