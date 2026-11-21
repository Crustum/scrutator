<?php
declare(strict_types=1);

namespace TestApp\Model\Entity;

use Cake\ORM\Entity;

/**
 * Visibility scan target.
 *
 * @property int $id
 * @property string $name
 * @property string $secret
 * @property string $internal_note
 */
class Visibility extends Entity
{
    /**
     * Fields that can be mass assigned.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'id' => true,
        'name' => true,
        'secret' => true,
        'internal_note' => true,
        'display_name' => true,
    ];

    /**
     * Virtual fields exposed by the entity.
     *
     * @var list<string>
     */
    protected array $_virtual = [
        'display_name',
    ];

    /**
     * Display name value.
     *
     * @return string
     */
    protected function _getDisplayName(): string
    {
        return (string)$this->get('name');
    }
}
