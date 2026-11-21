<?php
declare(strict_types=1);

namespace TestApp\Model\Table;

use Cake\ORM\Table;

/**
 * Docblock binding table pointing at a missing table on purpose.
 */
class DocBlockBindingsTable extends Table
{
    /**
     * Initialize the table.
     *
     * @param array<string, mixed> $config Configuration
     * @return void
     */
    public function initialize(array $config): void
    {
        $this->setTable('doc_block_bindings_no_table');
    }
}
