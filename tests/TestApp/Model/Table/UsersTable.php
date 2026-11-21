<?php
declare(strict_types=1);

namespace TestApp\Model\Table;

use Cake\ORM\Table;

/**
 * Users table with post associations.
 */
class UsersTable extends Table
{
    /**
     * Initialize the table.
     *
     * @param array<string, mixed> $config Configuration
     * @return void
     */
    public function initialize(array $config): void
    {
        $this->hasMany('Posts');
        $this->hasOne('Post', ['className' => 'Posts']);
    }
}
