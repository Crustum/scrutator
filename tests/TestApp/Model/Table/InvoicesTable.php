<?php
declare(strict_types=1);

namespace TestApp\Model\Table;

use Crustum\Scrutator\Test\Support\PackageTable;

/**
 * Invoices table with ancestry outside the scanned paths.
 */
class InvoicesTable extends PackageTable
{
    /**
     * Initialize the table.
     *
     * @param array<string, mixed> $config Configuration
     * @return void
     */
    public function initialize(array $config): void
    {
    }
}
