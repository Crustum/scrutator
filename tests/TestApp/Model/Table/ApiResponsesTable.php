<?php
declare(strict_types=1);

namespace TestApp\Model\Table;

use Cake\ORM\Table;

/**
 * API responses table created by users.
 */
class ApiResponsesTable extends Table
{
    /**
     * Initialize the table.
     *
     * @param array<string, mixed> $config Configuration
     * @return void
     */
    public function initialize(array $config): void
    {
        $this->belongsTo('CreatedBy', ['className' => 'Users', 'foreignKey' => 'user_id']);
    }
}
