<?php
declare(strict_types=1);

/**
 * Test database schema for Crustum/Scrutator.
 *
 * Loaded once by the Cake TestSuite SchemaLoader for every suite run.
 * Tables mirror the upstream workbench migrations (users, posts) plus the
 * scan-target models (comments, audit entries).
 *
 * @return array<string, mixed>
 */
return [
    'users' => [
        'columns' => [
            'id' => ['type' => 'integer', 'autoIncrement' => true, 'null' => false],
            'name' => ['type' => 'string', 'length' => 255, 'null' => true],
            'email' => ['type' => 'string', 'length' => 255, 'null' => true],
            'email_verified_at' => ['type' => 'datetime', 'null' => true],
            'password' => ['type' => 'string', 'length' => 255, 'null' => true],
            'remember_token' => ['type' => 'string', 'length' => 100, 'null' => true],
            'created' => ['type' => 'datetime', 'null' => true],
            'modified' => ['type' => 'datetime', 'null' => true],
        ],
        'constraints' => [
            'primary' => ['type' => 'primary', 'columns' => ['id']],
            'unique_email' => ['type' => 'unique', 'columns' => ['email']],
        ],
    ],
    'posts' => [
        'columns' => [
            'id' => ['type' => 'integer', 'autoIncrement' => true, 'null' => false],
            'user_id' => ['type' => 'integer', 'null' => true],
            'title' => ['type' => 'string', 'length' => 255, 'null' => true],
            'content' => ['type' => 'string', 'length' => 255, 'null' => true],
            'created' => ['type' => 'datetime', 'null' => true],
            'modified' => ['type' => 'datetime', 'null' => true],
        ],
        'constraints' => [
            'primary' => ['type' => 'primary', 'columns' => ['id']],
        ],
    ],
    'comments' => [
        'columns' => [
            'id' => ['type' => 'integer', 'autoIncrement' => true, 'null' => false],
            'body' => ['type' => 'text', 'null' => true],
            'post_id' => ['type' => 'integer', 'null' => true],
            'user_id' => ['type' => 'integer', 'null' => true],
        ],
        'constraints' => [
            'primary' => ['type' => 'primary', 'columns' => ['id']],
        ],
    ],
    'audit_entries' => [
        'columns' => [
            'id' => ['type' => 'integer', 'autoIncrement' => true, 'null' => false],
            'created' => ['type' => 'datetime', 'null' => true],
            'modified' => ['type' => 'datetime', 'null' => true],
        ],
        'constraints' => [
            'primary' => ['type' => 'primary', 'columns' => ['id']],
        ],
    ],
];
