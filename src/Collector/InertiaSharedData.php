<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Cake\Collection\CollectionInterface;
use Crustum\InertiaCakephp\Middleware\InertiaMiddleware;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzed\PropertyResult;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\BoolType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;
use Crustum\Investigator\Type\UnionType;
use Crustum\Scrutator\Component\InertiaSharedData as SharedDataComponent;
use ReflectionClass;

/**
 * Inertia shared data collector.
 *
 * Discovers application middleware extending the Inertia middleware and maps
 * each one to a shared data component. The shared shape comes from the
 * analyzed `share()` return type, normalized so union renders collapse into
 * one array shape. The `withAllErrors` flag mirrors the middleware property
 * of the same name.
 *
 * The middleware base class resolves at compile time only (`::class`
 * never triggers autoloading), so the collector never hard-depends on the
 * Inertia package: hosts without it simply discover no middleware.
 */
class InertiaSharedData extends Collector
{
    /**
     * Inertia middleware base class name.
     *
     * @var string Inertia middleware class
     */
    protected const MIDDLEWARE = InertiaMiddleware::class;

    /**
     * Investigator analyzer used to read share shapes and flags.
     *
     * @var \Crustum\Investigator\Analyzer\Analyzer Analyzer
     */
    protected Analyzer $analyzer;

    /**
     * @param \Crustum\Investigator\Analyzer\Analyzer $analyzer Analyzer reading middleware classes
     */
    public function __construct(Analyzer $analyzer)
    {
        $this->analyzer = $analyzer;
    }

    /**
     * Collect shared data components from the scanned paths.
     *
     * @return \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\InertiaSharedData> Collected shared data components
     */
    public function collect(): CollectionInterface
    {
        /** @var \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\InertiaSharedData> $shared */
        $shared = collection($this->inventory()->classesExtending(static::MIDDLEWARE))
            ->map($this->processSharedData(...))
            ->values();

        return collection($shared->toList());
    }

    /**
     * Map a middleware class to its shared data component.
     *
     * Middleware without an analyzable `share()` method shares nothing.
     *
     * @param string $class Middleware class name
     * @return \Crustum\Scrutator\Component\InertiaSharedData Shared data component
     */
    protected function processSharedData(string $class): SharedDataComponent
    {
        if (!class_exists($class)) {
            return new SharedDataComponent(new ArrayType([]));
        }

        $result = $this->analyzer->analyzeClass($class)->result();

        if (!$result instanceof ClassLikeResult) {
            return new SharedDataComponent(new ArrayType([]));
        }

        $method = $result->hasMethod('share') ? $result->getMethod('share') : null;

        if (!$method instanceof MethodResult) {
            return new SharedDataComponent(new ArrayType([]));
        }

        return new SharedDataComponent($this->sharedData($method->returnType()), $this->withAllErrors($result));
    }

    /**
     * Normalize a `share()` return type to one array shape.
     *
     * Union renders collapse key by key: every type seen for a key becomes a
     * union member, so conditional shares stay represented.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $data Analyzed share return type
     * @return \Crustum\Investigator\Type\ArrayType Normalized shared shape
     */
    protected function sharedData(TypeContract $data): ArrayType
    {
        if (!$data instanceof UnionType) {
            return $data instanceof ArrayType ? $data : new ArrayType([]);
        }

        /** @var array<string, list<\Crustum\Investigator\Type\Contract\Type>> $grouped */
        $grouped = collection($data->types)
            ->filter(fn(TypeContract $type): bool => $type instanceof ArrayType)
            ->reduce(
                function (array $carry, ArrayType $type): array {
                    foreach ($type->value as $key => $value) {
                        $carry[$key] ??= [];
                        $carry[$key][] = $value;
                    }

                    return $carry;
                },
                [],
            );

        /** @var array<string, \Crustum\Investigator\Type\Contract\Type> $merged */
        $merged = collection($grouped)
            ->map(fn(array $values): TypeContract => Type::union(...$values))
            ->toArray();

        return new ArrayType($merged);
    }

    /**
     * Read the `withAllErrors` flag off analyzed middleware.
     *
     * Only a boolean property defaulting to literal `true` counts; anything
     * else (missing, non-boolean, or false) shares errors per bag. The
     * default comes from runtime reflection because analysis resolves the
     * declared type but not native property defaults.
     *
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $analyzed Analyzed middleware class
     * @return bool Whether all errors are shared
     */
    protected function withAllErrors(ClassLikeResult $analyzed): bool
    {
        if (!$analyzed->hasProperty('withAllErrors')) {
            return false;
        }

        $property = $analyzed->getProperty('withAllErrors');

        if (!$property instanceof PropertyResult || !$property->type instanceof BoolType) {
            return false;
        }

        $name = $analyzed->name();

        if (!class_exists($name)) {
            return false;
        }

        $defaults = (new ReflectionClass($name))->getDefaultProperties();

        return ($defaults['withAllErrors'] ?? null) === true;
    }
}
