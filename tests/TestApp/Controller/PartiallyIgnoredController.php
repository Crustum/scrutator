<?php
declare(strict_types=1);

namespace TestApp\Controller;

use TestApp\Attribute\Ignore;

/**
 * Partially ignored controller scan target.
 */
class PartiallyIgnoredController
{
    /**
     * Return kept data.
     *
     * @return array<string, string>
     */
    public function keep(): array
    {
        return ['keep' => 'value'];
    }

    /**
     * Return hidden data.
     *
     * @return array<string, string>
     */
    #[Ignore]
    public function hidden(): array
    {
        return ['secret' => 'value'];
    }
}
