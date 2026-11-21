<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * Users fixture mirroring the upstream workbench seeder.
 */
class UsersFixture extends TestFixture
{
    /**
     * Table name.
     *
     * @var string
     */
    public string $table = 'users';

    /**
     * Fixture records.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $records = [
        [
            'id' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'email_verified_at' => null,
            'password' => 'secret',
            'remember_token' => null,
            'created' => null,
            'modified' => null,
        ],
    ];
}
