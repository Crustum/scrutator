<?php
declare(strict_types=1);

namespace TestApp\Controller;

use TestApp\Attribute\Ignore;

/**
 * Fully ignored controller scan target.
 */
#[Ignore]
class IgnoredController
{
    /**
     * Return secret data.
     *
     * @return array<string, string>
     */
    public function index(): array
    {
        return ['secret' => 'value'];
    }
}
