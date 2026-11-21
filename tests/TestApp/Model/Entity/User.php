<?php
declare(strict_types=1);

namespace TestApp\Model\Entity;

use Cake\ORM\Entity;

/**
 * Test application user.
 */
class User extends Entity
{
    /**
     * Fields that can be mass assigned.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'name' => true,
        'email' => true,
        'password' => true,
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
}
