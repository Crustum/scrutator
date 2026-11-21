<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

use Crustum\Investigator\Type\Contract\Type;
use Crustum\Scrutator\Trait\HasFilePathTrait;

/**
 * Entity with its attributes and relations.
 *
 * The name is the entity class; the table behind it supplies associations and
 * validation. Cake entities have no visible whitelist and no snake-case
 * opt-out, so those Eloquent concepts are absent here.
 */
class Entity
{
    use HasFilePathTrait;

    /**
     * @var array<string, \Crustum\Investigator\Type\Contract\Type>
     */
    protected array $attributes = [];

    /**
     * @var array<string, \Crustum\Investigator\Type\Contract\Type>
     */
    protected array $relations = [];

    /**
     * @var list<string>
     */
    protected array $hidden = [];

    /**
     * @var list<string>
     */
    protected array $appends = [];

    /**
     * @param string $name Entity class name
     */
    public function __construct(public readonly string $name)
    {
    }

    /**
     * @return array<string, \Crustum\Investigator\Type\Contract\Type>
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * @return array<string, \Crustum\Investigator\Type\Contract\Type>
     */
    public function getRelations(): array
    {
        return $this->relations;
    }

    /**
     * @param string $name Attribute name
     * @param \Crustum\Investigator\Type\Contract\Type $type Attribute type
     * @return void
     */
    public function addAttribute(string $name, Type $type): void
    {
        $this->attributes[$name] = $type;
    }

    /**
     * @param string $name Relation name
     * @param \Crustum\Investigator\Type\Contract\Type $type Relation type
     * @return void
     */
    public function addRelation(string $name, Type $type): void
    {
        $this->relations[$name] = $type;
    }

    /**
     * @param list<string> $hidden Hidden fields
     * @return void
     */
    public function setHidden(array $hidden): void
    {
        $this->hidden = $hidden;
    }

    /**
     * @return list<string>
     */
    public function getHidden(): array
    {
        return $this->hidden;
    }

    /**
     * @param list<string> $appends Appended fields
     * @return void
     */
    public function setAppends(array $appends): void
    {
        $this->appends = $appends;
    }

    /**
     * @return list<string>
     */
    public function getAppends(): array
    {
        return $this->appends;
    }

    /**
     * Attributes and relations minus the entity's hidden list.
     *
     * @return array<string, \Crustum\Investigator\Type\Contract\Type>
     */
    public function visibleProperties(): array
    {
        $properties = array_merge($this->attributes, $this->relations);

        if ($this->hidden !== []) {
            return array_diff_key($properties, array_flip($this->hidden));
        }

        return $properties;
    }
}
