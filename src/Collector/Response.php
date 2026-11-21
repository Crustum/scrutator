<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Closure;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\Analyzer\ArrayableResolver;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type;
use Crustum\Investigator\Type\Entity\InertiaRender;
use Crustum\Investigator\Type\IntersectionType;
use Crustum\Investigator\Type\UnionType;
use Crustum\Scrutator\Component\JsonApiResponse;
use Crustum\Scrutator\Component\ResourceResponse;
use Crustum\Scrutator\Support\AnalyzesRoutesTrait;
use ReflectionClass;
use Throwable;

/**
 * Response collector.
 *
 * Class-type returns are read structurally: a `toArray` shape makes an
 * arrayable a JSON response, while a static `$type` string marks a JSON:API
 * resource. The investigator's resource entities predate Cake support, so the
 * collector maps its own equivalents instead of waiting on them.
 */
class Response
{
    use AnalyzesRoutesTrait;

    /**
     * @param \Crustum\Investigator\Analyzer\Analyzer $analyzer Analyzer
     * @param \Crustum\Investigator\Analyzer\ArrayableResolver $arrayableResolver Arrayable resolver
     */
    public function __construct(
        protected Analyzer $analyzer,
        protected ArrayableResolver $arrayableResolver,
    ) {
    }

    /**
     * CakePHP ignores controller action return values (payloads render
     * through views, not `return`), so only framework-meaningful results
     * map: Inertia renders feed the page registry, resource shapes feed
     * the typed payloads.
     *
     * @param array<string, mixed> $action Route action
     * @return list<string|\Crustum\Scrutator\Component\ResourceResponse|\Crustum\Scrutator\Component\JsonApiResponse>
     */
    public function parseResponse(array $action): array
    {
        $result = $this->analyzeRoute($action);

        if (!$result instanceof MethodResult) {
            return [];
        }

        return array_merge(
            $this->getInertiaResponse($result),
            $this->getResourceResponse($result),
            $this->getJsonApiResponse($result),
        );
    }

    /**
     * @param \Crustum\Investigator\Analyzed\MethodResult $result Analyzed method
     * @return list<string>
     */
    protected function getInertiaResponse(MethodResult $result): array
    {
        /** @var list<\Crustum\Investigator\Type\Entity\InertiaRender> $responses */
        $responses = $this->filterReturnTypesFor(
            $result,
            fn($type): bool => $type instanceof InertiaRender,
        );

        foreach (array_merge($result->inertiaRenders(), $responses) as $response) {
            InertiaComponents::addComponent($response->view, $response->data, $this->arrayableResolver);
        }

        return array_values(array_unique(array_map(
            fn(InertiaRender $response): string => $response->view,
            array_merge($result->inertiaRenders(), $responses),
        )));
    }

    /**
     * @param \Crustum\Investigator\Analyzed\MethodResult $result Analyzed method
     * @return list<\Crustum\Scrutator\Component\ResourceResponse>
     */
    protected function getResourceResponse(MethodResult $result): array
    {
        /** @var list<\Crustum\Investigator\Type\ClassType> $responses */
        $responses = $this->filterReturnTypesFor(
            $result,
            fn($type): bool => $type instanceof ClassType
                && $this->isResource($type)
                && !$this->isJsonApiResource($type->resolved()),
        );

        $singles = array_map(
            fn(ClassType $response): ResourceResponse => $this->toResourceResponse($response, false),
            $responses,
        );

        /** @var list<\Crustum\Investigator\Type\ArrayType> $arrays */
        $arrays = $this->filterReturnTypesFor(
            $result,
            fn($type): bool => $type instanceof ArrayType,
        );

        $collections = [];

        foreach ($arrays as $array) {
            if (!$this->isResourceCollection($array)) {
                continue;
            }

            $element = $this->collectionElement($array);

            if (!$element instanceof ClassType || $this->isJsonApiResource($element->resolved())) {
                continue;
            }

            $collections[] = $this->toResourceResponse($element, true);
        }

        return array_merge($singles, $collections);
    }

    /**
     * Whether an array shape holds resource objects.
     *
     * @param \Crustum\Investigator\Type\ArrayType $type Array type
     * @return bool
     */
    protected function isResourceCollection(ArrayType $type): bool
    {
        $element = $this->collectionElement($type);

        return $element instanceof ClassType && $this->isResource($element);
    }

    /**
     * Read a resource element out of a collection shape.
     *
     * @param \Crustum\Investigator\Type\ArrayType $type Array type
     * @return \Crustum\Investigator\Type\ClassType|null
     */
    protected function collectionElement(ArrayType $type): ?ClassType
    {
        $values = array_values($type->value);
        $first = $values[0] ?? null;

        return $first instanceof ClassType ? $first : null;
    }

    /**
     * @param \Crustum\Investigator\Analyzed\MethodResult $result Analyzed method
     * @return list<\Crustum\Scrutator\Component\JsonApiResponse>
     */
    protected function getJsonApiResponse(MethodResult $result): array
    {
        /** @var list<\Crustum\Investigator\Type\ClassType> $responses */
        $responses = $this->filterReturnTypesFor(
            $result,
            fn($type): bool => $type instanceof ClassType && $this->isJsonApiResource($type->resolved()),
        );

        return array_map($this->toJsonApiResponse(...), $responses);
    }

    /**
     * @param \Crustum\Investigator\Analyzed\MethodResult $result Analyzed method
     * @param \Closure $filter Filter
     * @return list<mixed>
     */
    protected function filterReturnTypesFor(MethodResult $result, Closure $filter): array
    {
        $returnType = $result->returnType();

        $returnTypes = $returnType instanceof UnionType || $returnType instanceof IntersectionType
            ? $returnType->types
            : [$returnType];

        return array_values(array_filter($returnTypes, $filter));
    }

    /**
     * Whether a class is an API resource: a `toArray` shape that the arrayable
     * resolver cannot already handle, i.e. a plain DTO rather than an entity
     * or a serializable value object.
     *
     * @param \Crustum\Investigator\Type\ClassType $type Class type
     * @return bool
     */
    protected function isResource(ClassType $type): bool
    {
        $class = $type->resolved();

        if (!class_exists($class)) {
            return false;
        }

        $reflection = new ReflectionClass($class);

        if (!$reflection->hasMethod('toArray')) {
            return false;
        }

        return !$this->arrayableResolver->resolve(new ClassType($class)) instanceof Type;
    }

    /**
     * Whether a class is a JSON:API resource: an API resource with a static
     * string `$type`, mirroring the JSON:API resource marker.
     *
     * @param string $class Class name
     * @return bool
     */
    protected function isJsonApiResource(string $class): bool
    {
        if (!class_exists($class)) {
            return false;
        }

        if (!$this->isResource(new ClassType($class))) {
            return false;
        }

        $reflection = new ReflectionClass($class);

        if (!$reflection->hasProperty('type')) {
            return false;
        }

        $property = $reflection->getProperty('type');

        return $property->isStatic() && $property->getDefaultValue() !== null && is_string($property->getDefaultValue());
    }

    /**
     * @param \Crustum\Investigator\Type\ClassType $response Class type
     * @param bool $isCollection Whether the response is a collection
     * @return \Crustum\Scrutator\Component\ResourceResponse
     */
    protected function toResourceResponse(ClassType $response, bool $isCollection): ResourceResponse
    {
        $data = $this->resolveToArrayShape($response->resolved());

        return new ResourceResponse(
            resourceClass: $response->resolved(),
            data: $data,
            isCollection: $isCollection,
            wrap: $isCollection ? null : 'data',
            additional: $this->resolveWithShape($response->resolved()),
        );
    }

    /**
     * @param \Crustum\Investigator\Type\ClassType $response Class type
     * @return \Crustum\Scrutator\Component\JsonApiResponse
     */
    protected function toJsonApiResponse(ClassType $response): JsonApiResponse
    {
        $data = $this->resolveToArrayShape($response->resolved());

        return new JsonApiResponse(
            resourceClass: $response->resolved(),
            attributes: $data,
            relationships: [],
            links: [],
            meta: [],
            isCollection: false,
            additional: $this->resolveWithShape($response->resolved()),
        );
    }

    /**
     * Resolve the `toArray` shape of a resource class.
     *
     * @param string $class Class name
     * @return array<string, mixed>
     */
    protected function resolveToArrayShape(string $class): array
    {
        if (!class_exists($class)) {
            return [];
        }

        try {
            $analyzed = $this->analyzer->analyzeClass($class)->result();
        } catch (Throwable) {
            return [];
        }

        if (!$analyzed instanceof ClassLikeResult) {
            return [];
        }

        $method = $analyzed->getMethod('toArray');

        if (!$method instanceof MethodResult) {
            return [];
        }

        $returnType = $method->returnType();

        return $returnType instanceof ArrayType ? $returnType->value : [];
    }

    /**
     * Resolve the `with` additional data of a resource class.
     *
     * @param string $class Class name
     * @return array<string, mixed>
     */
    protected function resolveWithShape(string $class): array
    {
        if (!class_exists($class)) {
            return [];
        }

        try {
            $analyzed = $this->analyzer->analyzeClass($class)->result();
        } catch (Throwable) {
            return [];
        }

        if (!$analyzed instanceof ClassLikeResult) {
            return [];
        }

        $method = $analyzed->getMethod('with');

        if (!$method instanceof MethodResult) {
            return [];
        }

        $returnType = $method->returnType();

        return $returnType instanceof ArrayType ? $returnType->value : [];
    }
}
