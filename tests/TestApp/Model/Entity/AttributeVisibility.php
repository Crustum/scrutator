<?php
declare(strict_types=1);

namespace TestApp\Model\Entity;

use Cake\ORM\Entity;

/**
 * Attribute visibility scan target.
 */
class AttributeVisibility extends Entity
{
    /**
     * Fields that can be mass assigned.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'id' => true,
        'name' => true,
        'email' => true,
    ];

    /**
     * Fields hidden from serialization.
     *
     * @var list<string>
     */
    protected array $_hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Virtual fields exposed by the entity.
     *
     * @var list<string>
     */
    protected array $_virtual = [
        'avatar_url',
        'full_name',
    ];

    /**
     * Avatar URL value.
     *
     * @return string
     */
    protected function _getAvatarUrl(): string
    {
        return 'https://example.test/avatar.png';
    }

    /**
     * Full name value.
     *
     * @return string
     */
    protected function _getFullName(): string
    {
        return (string)$this->get('name');
    }
}
