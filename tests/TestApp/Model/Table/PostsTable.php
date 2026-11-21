<?php
declare(strict_types=1);

namespace TestApp\Model\Table;

use Cake\ORM\Table;

/**
 * Posts table belonging to users.
 */
class PostsTable extends Table
{
    /**
     * Initialize the table.
     *
     * @param array<string, mixed> $config Configuration
     * @return void
     */
    public function initialize(array $config): void
    {
        $this->belongsTo('Users');
    }
}
