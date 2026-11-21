<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * Posts fixture mirroring the upstream workbench posts table.
 */
class PostsFixture extends TestFixture
{
    /**
     * Table name.
     *
     * @var string
     */
    public string $table = 'posts';

    /**
     * Fixture records.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $records = [
        [
            'id' => 1,
            'user_id' => 1,
            'title' => 'Hello',
            'content' => 'World',
            'created' => null,
            'modified' => null,
        ],
    ];
}
