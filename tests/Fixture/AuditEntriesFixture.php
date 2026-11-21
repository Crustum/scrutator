<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * Audit entries fixture.
 */
class AuditEntriesFixture extends TestFixture
{
    /**
     * Table name.
     *
     * @var string
     */
    public string $table = 'audit_entries';

    /**
     * Fixture records.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $records = [
        [
            'id' => 1,
            'created' => null,
            'modified' => null,
        ],
    ];
}
