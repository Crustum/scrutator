<?php
declare(strict_types=1);

namespace TestApp\Model\Table;

use Cake\ORM\Table;

/**
 * Vaults table holding secrets.
 */
class VaultsTable extends Table
{
    /**
     * Initialize the table.
     *
     * @param array<string, mixed> $config Configuration
     * @return void
     */
    public function initialize(array $config): void
    {
        $this->hasMany('SecretModels');
    }
}
