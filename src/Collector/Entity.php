<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Cake\Collection\CollectionInterface;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Association;
use Cake\ORM\Entity as CakeEntity;
use Cake\ORM\Table;
use Cake\Utility\Inflector;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\PropertyResult;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Scrutator\Component\Entity as EntityComponent;
use Crustum\Scrutator\Support\Ignores;
use ReflectionClass;
use Throwable;

/**
 * Cake entity collector.
 *
 * Entities are the discovery unit: they are what controllers, resources, and
 * events type-hint. The table behind each entity supplies associations and
 * validation; columns come from `@property` docblocks with the table schema
 * (read by the investigator when a connection is available) underneath.
 * Tables whose entity cannot be resolved are collected under their own name
 * so nothing discovered is silently dropped.
 */
class Entity extends Collector
{
    /**
     * @var array<string, \Crustum\Scrutator\Component\Entity>
     */
    protected array $entityComponents = [];

    /**
     * @var array<string, true>
     */
    protected array $ignoredEntities = [];

    /**
     * @param \Crustum\Investigator\Analyzer\Analyzer $analyzer Analyzer
     */
    public function __construct(protected Analyzer $analyzer)
    {
        $this->entityComponents = [];
    }

    /**
     * @return \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\Entity>
     */
    public function collect(): CollectionInterface
    {
        $tables = $this->inventory()->classesExtending(Table::class);
        $tableByEntity = [];
        $tableUnits = [];

        foreach ($tables as $table) {
            if (!class_exists($table)) {
                continue;
            }

            $entity = $this->entityClassFor($table);

            if ($entity === null) {
                $tableUnits[$table] = null;

                continue;
            }

            $tableByEntity[$entity] = $table;
        }

        $entities = $this->inventory()->classesExtending(CakeEntity::class);
        $entityUnits = [];

        foreach ($entities as $entity) {
            if (!class_exists($entity)) {
                continue;
            }

            if (!is_subclass_of($entity, EntityInterface::class, true)) {
                continue;
            }

            $entityUnits[$entity] = $tableByEntity[$entity] ?? $this->tableClassFor($entity);
        }

        foreach ($tableByEntity as $entity => $table) {
            $entityUnits[$entity] ??= $table;
        }

        foreach ($tableUnits as $table => $unit) {
            if (!class_exists($table)) {
                continue;
            }

            $this->toComponent($table, $unit);
        }

        foreach ($entityUnits as $entity => $table) {
            if (!class_exists($entity)) {
                continue;
            }

            $this->toComponent($entity, $table);
        }

        $components = array_values($this->entityComponents);

        return collection($components);
    }

    /**
     * @param class-string $name Entity or table class name
     * @return \Crustum\Scrutator\Component\Entity|null
     */
    public function get(string $name): ?EntityComponent
    {
        $found = $this->getCollection()
            ->filter(fn(EntityComponent $component): bool => $component->name === $name)
            ->first();

        return $found instanceof EntityComponent ? $found : null;
    }

    /**
     * @param class-string $class Entity or table class name
     * @param string|null $table Table class name behind the entity
     * @return void
     */
    protected function toComponent(string $class, ?string $table): void
    {
        $result = $this->analyzer->analyzeClass($class)->result();

        if (!$result instanceof ClassLikeResult) {
            return;
        }

        $entity = $table === null || !class_exists($table) ? null : $this->entityClassFor($table);

        if ($result->isIgnored() || Ignores::markedClass($class)) {
            $this->ignoredEntities[$class] = true;

            return;
        }

        if ($entity !== null && $entity !== $class && Ignores::markedClass($entity)) {
            $this->ignoredEntities[$class] = true;

            return;
        }

        $entityComponent = new EntityComponent($entity ?? $class);

        $source = $entity ?? $class;
        $entityComponent->setHidden($this->getEntityArrayProperty($source, '_hidden'));
        $entityComponent->setAppends($this->getEntityArrayProperty($source, '_virtual'));

        $this->entityComponents[$entityComponent->name] = $entityComponent;
        $entityComponent->setFilePath($result->filePath());

        foreach ($result->publicProperties() as $property) {
            if ($property->modelAttribute || $property->fromDocBlock) {
                $type = $property->type;

                if ($type instanceof TypeContract) {
                    $entityComponent->addAttribute($property->name, $type);
                }
            }

            if ($property->modelRelation) {
                $this->addRelation($entityComponent, $property);
            }
        }

        $this->addEntityDocBlockAttributes($entityComponent, $entity ?? $class);
        $this->addTableAssociations($entityComponent, $table);
    }

    /**
     * Add an association as a component relation.
     *
     * Collections become arrays of the related entity; singular relations stay
     * nullable entity references. Cake has no static eager loading, so nothing
     * is ever required.
     *
     * @param \Crustum\Scrutator\Component\Entity $entityComponent Component
     * @param \Crustum\Investigator\Analyzed\PropertyResult $property Relation property
     * @return void
     */
    protected function addRelation(EntityComponent $entityComponent, PropertyResult $property): void
    {
        $type = $property->type;

        if ($type instanceof ArrayShapeType && $type->valueType instanceof ClassType) {
            $related = $type->valueType->value;

            if (Ignores::markedClass($related)) {
                $this->ignoredEntities[$related] = true;

                return;
            }

            $entityComponent->addRelation(
                $property->name,
                (new ArrayType([$type->valueType]))->required(false),
            );

            return;
        }

        if (!$type instanceof ClassType) {
            return;
        }

        if (Ignores::markedClass($type->value)) {
            $this->ignoredEntities[$type->value] = true;

            return;
        }

        $entityComponent->addRelation($property->name, (clone $type)->required(false));
    }

    /**
     * Merge `@property` docblock attributes from the entity.
     *
     * Entities of tables without a physical table have no schema columns, so
     * the entity docblock is their only attribute source.
     *
     * @param \Crustum\Scrutator\Component\Entity $entityComponent Component
     * @param class-string $class Entity or table class name
     * @return void
     */
    protected function addEntityDocBlockAttributes(EntityComponent $entityComponent, string $class): void
    {
        if (!is_subclass_of($class, EntityInterface::class, true)) {
            return;
        }

        $result = $this->analyzer->analyzeClass($class)->result();

        if (!$result instanceof ClassLikeResult) {
            return;
        }

        foreach ($result->publicProperties() as $property) {
            if (!$property->fromDocBlock) {
                continue;
            }

            if (array_key_exists($property->name, $entityComponent->getAttributes())) {
                continue;
            }

            $type = $property->type;

            if ($type instanceof TypeContract) {
                $entityComponent->addAttribute($property->name, $type);
            }
        }
    }

    /**
     * Add runtime table associations the analysis did not already cover.
     *
     * The investigator merges the same associations during analysis; this pass
     * only fills properties the merge missed, keyed by association property
     * name so nothing is recorded twice.
     *
     * @param \Crustum\Scrutator\Component\Entity $entityComponent Component
     * @param string|null $table Table class name
     * @return void
     */
    protected function addTableAssociations(EntityComponent $entityComponent, ?string $table): void
    {
        if ($table === null || !class_exists($table)) {
            return;
        }

        $instance = new $table();

        if (!$instance instanceof Table) {
            return;
        }

        foreach ($instance->associations() as $association) {
            try {
                $name = $association->getProperty();
                $related = $association->getTarget()->getEntityClass();
                $type = $association->type();
            } catch (Throwable) {
                continue;
            }

            if ($name === '') {
                continue;
            }

            if (array_key_exists($name, $entityComponent->getRelations())) {
                continue;
            }

            if (!is_subclass_of($related, EntityInterface::class, true)) {
                continue;
            }

            if (Ignores::markedClass($related)) {
                $this->ignoredEntities[$related] = true;

                continue;
            }

            $isCollection = $type === Association::ONE_TO_MANY || $type === Association::MANY_TO_MANY;

            if ($isCollection) {
                $entityComponent->addRelation($name, (new ArrayType([new ClassType($related)]))->required(false));
            } else {
                $entityComponent->addRelation($name, (new ClassType($related))->nullable()->required(false));
            }
        }
    }

    /**
     * Resolve the entity class for a table.
     *
     * @param class-string $table Table class name
     * @return class-string|null
     */
    protected function entityClassFor(string $table): ?string
    {
        if (!class_exists($table)) {
            return null;
        }

        $instance = new $table();

        if (!$instance instanceof Table) {
            return null;
        }

        try {
            $entity = $instance->getEntityClass();
        } catch (Throwable) {
            return null;
        }

        return is_subclass_of($entity, EntityInterface::class, true) ? $entity : null;
    }

    /**
     * Resolve the table class behind an entity by naming convention.
     *
     * Mirrors the investigator's table lookup: `Model\Entity\X` lives behind
     * `Model\Table\XsTable`.
     *
     * @param class-string $entity Entity class name
     * @return class-string|null
     */
    protected function tableClassFor(string $entity): ?string
    {
        $position = strrpos($entity, '\\Entity\\');

        if ($position === false) {
            return null;
        }

        $table = substr($entity, 0, $position)
            . '\\Table\\'
            . Inflector::pluralize(substr($entity, $position + strlen('\\Entity\\')))
            . 'Table';

        if (!class_exists($table) || !is_subclass_of($table, Table::class, true)) {
            return null;
        }

        return $table;
    }

    /**
     * Read hidden and virtual defaults off the entity.
     *
     * @param class-string $class Entity or table class name
     * @param string $key Entity default property name
     * @return list<string>
     */
    protected function getEntityArrayProperty(string $class, string $key): array
    {
        $entity = is_subclass_of($class, EntityInterface::class, true) ? $class : null;

        if ($entity === null) {
            return [];
        }

        $defaults = (new ReflectionClass($entity))->getDefaultProperties();

        if (!isset($defaults[$key]) || !is_array($defaults[$key])) {
            return [];
        }

        return array_values(array_filter($defaults[$key], is_string(...)));
    }
}
