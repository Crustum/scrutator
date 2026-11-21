<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Support;

use Crustum\Investigator\Type\Type;
use ReflectionNamedType;
use ReflectionParameter;

/**
 * Route placeholder with its binding type.
 */
class RouteParameter
{
    /**
     * Placeholder shape, with a `?` suffix when optional.
     *
     * @var string
     */
    public readonly string $placeholder;

    /**
     * Resolved binding types.
     *
     * @var list<\Crustum\Investigator\Type\Contract\Type>
     */
    public readonly array $types;

    /**
     * @param string $name Parameter name
     * @param bool $optional Whether the parameter is optional
     * @param string|null $key Binding key
     * @param mixed $default Default value
     * @param \ReflectionParameter|null $bound Bound action parameter
     */
    public function __construct(
        public readonly string $name,
        public readonly bool $optional,
        public ?string $key,
        public readonly mixed $default,
        public readonly ?ReflectionParameter $bound = null,
    ) {
        $this->placeholder = $optional ? "{{$name}?}" : "{{$name}}";
        $this->types = $this->resolveTypes();
        $this->nullable = $this->resolveNullable();
    }

    /**
     * Whether the parameter accepts null.
     *
     * @var bool
     */
    public readonly bool $nullable;

    /**
     * Whether the parameter accepts null.
     *
     * Bound action params report their own nullability, otherwise the
     * default decides: an explicit null default is nullable.
     *
     * @return bool
     */
    protected function resolveNullable(): bool
    {
        if ($this->bound instanceof ReflectionParameter) {
            return $this->bound->allowsNull();
        }

        return $this->default === null && $this->optional;
    }

    /**
     * @return list<\Crustum\Investigator\Type\Contract\Type>
     */
    protected function resolveTypes(): array
    {
        $default = [Type::string(), Type::number()];

        if (!$this->bound instanceof ReflectionParameter) {
            return $default;
        }

        $model = static::parameterClassName($this->bound);

        if (!$model) {
            return $default;
        }

        [$type, $this->key] = RouteBindingResolver::resolveTypeAndKey($model, $this->key);

        if (!$type) {
            return $default;
        }

        return [$type];
    }

    /**
     * Read the class name off a bound action parameter.
     *
     * @param \ReflectionParameter $parameter Action parameter
     * @return class-string|null
     */
    protected static function parameterClassName(ReflectionParameter $parameter): ?string
    {
        $type = $parameter->getType();

        if (!$type instanceof ReflectionNamedType || $type->isBuiltin()) {
            return null;
        }

        $name = $type->getName();

        if (!class_exists($name) && !interface_exists($name) && !enum_exists($name)) {
            return null;
        }

        return $name;
    }
}
