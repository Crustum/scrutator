<?php
declare(strict_types=1);

namespace TestApp\Model\Trait;

use TestApp\Attribute\Ignore;

/**
 * Shared virtual getters for post-like entities.
 */
trait HasNotesTrait
{
    /**
     * Public note value.
     *
     * @return string
     */
    protected function _getPublicNote(): string
    {
        return 'public';
    }

    /**
     * Secret note value excluded from generated output.
     *
     * @return string
     */
    #[Ignore]
    protected function _getSecretNote(): string
    {
        return 'secret';
    }
}
