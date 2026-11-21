<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * Comments fixture for the comment scan targets.
 */
class CommentsFixture extends TestFixture
{
    /**
     * Table name.
     *
     * @var string
     */
    public string $table = 'comments';

    /**
     * Fixture records.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $records = [
        [
            'id' => 1,
            'body' => 'Nice post',
            'post_id' => 1,
            'user_id' => 1,
        ],
    ];
}
