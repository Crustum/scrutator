<?php
declare(strict_types=1);

namespace TestApp\Model\Table;

use Cake\ORM\Table;

/**
 * Comments table belonging to posts and authors.
 */
class CommentsTable extends Table
{
    /**
     * Initialize the table.
     *
     * @param array<string, mixed> $config Configuration
     * @return void
     */
    public function initialize(array $config): void
    {
        $this->belongsTo('Posts');
        $this->belongsTo('AuthoredBy', ['className' => 'Users', 'foreignKey' => 'user_id']);
    }
}
