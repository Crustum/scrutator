<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Support;

use Cake\Datasource\EntityInterface;
use Cake\ORM\TableRegistry;
use Cake\Utility\Inflector;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;
use ReflectionClass;
use Throwable;

/**
 * Route binding type resolution for Cake entities.
 *
 * The entity's table schema answers first; `@property` docblock tags cover
 * entities pointing at tables the connection cannot describe. Anything else
 * keeps the default types.
 */
class RouteBindingResolver
{
    /**
     * Resolved types by entity and key.
     *
     * @var array<string, array{0: \Crustum\Investigator\Type\Contract\Type|null, 1: string|null}>
     */
    protected static array $resolved = [];

    /**
     * @param class-string $routable Entity class name
     * @param mixed $key Binding key
     * @return array{0: \Crustum\Investigator\Type\Contract\Type|null, 1: string|null}
     */
    public static function resolveTypeAndKey(string $routable, mixed $key): array
    {
        $key ??= 'id';

        if (!is_string($key) || !is_subclass_of($routable, EntityInterface::class)) {
            return [null, $key];
        }

        return static::$resolved[$routable . "\0" . $key] ??= static::resolve($routable, $key);
    }

    /**
     * @param class-string $routable Entity class name
     * @param string $key Binding key
     * @return array{0: \Crustum\Investigator\Type\Contract\Type|null, 1: string}
     */
    protected static function resolve(string $routable, string $key): array
    {
        $type = static::typeFromTableSchema($routable, $key)
            ?? static::typeFromDocBlock($routable, $key);

        return [$type, $key];
    }

    /**
     * Read the column type off the entity's table.
     *
     * The table instance exists only for introspection and is removed
     * afterwards, so schema reads never leak configured tables into the
     * shared locator and collide with fixture setup.
     *
     * @param class-string $routable Entity class name
     * @param string $key Binding key
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    protected static function typeFromTableSchema(string $routable, string $key): ?TypeContract
    {
        try {
            $alias = Inflector::pluralize((new ReflectionClass($routable))->getShortName());
        } catch (Throwable) {
            return null;
        }

        try {
            $columnType = TableRegistry::getTableLocator()->get($alias)->getSchema()->getColumnType($key);
        } catch (Throwable) {
            return null;
        } finally {
            TableRegistry::getTableLocator()->remove($alias);
        }

        return match ($columnType) {
            'integer', 'biginteger' => Type::int(),
            'string', 'text', 'uuid' => Type::string(),
            'float', 'decimal' => Type::number(),
            default => null,
        };
    }

    /**
     * Read the property type off `@property` docblock tags.
     *
     * @param class-string $routable Entity class name
     * @param string $key Binding key
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    protected static function typeFromDocBlock(string $routable, string $key): ?TypeContract
    {
        try {
            $doc = (new ReflectionClass($routable))->getDocComment();
        } catch (Throwable) {
            return null;
        }

        if ($doc === false) {
            return null;
        }

        if (!preg_match('/@property\s+(\S+)\s+\$' . preg_quote($key, '/') . '\b/', $doc, $matches)) {
            return null;
        }

        return match (strtolower($matches[1])) {
            'int', 'integer' => Type::int(),
            'string' => Type::string(),
            'float', 'double' => Type::number(),
            default => null,
        };
    }
}
