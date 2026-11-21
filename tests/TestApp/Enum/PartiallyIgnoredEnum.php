<?php
declare(strict_types=1);

namespace TestApp\Enum;

use TestApp\Attribute\Ignore;
use TestApp\Support\MetaCalls;

/**
 * Partially ignored enum scan target.
 */
enum PartiallyIgnoredEnum: string
{
    case PUBLIC_CASE = 'public';

    #[Ignore]
    case INTERNAL_CASE = 'internal';

    case OTHER_CASE = 'other';

    /**
     * Label for the case, recorded for metadata assertions.
     *
     * @return string
     */
    public function label(): string
    {
        MetaCalls::record($this->name);

        return ucfirst($this->value);
    }
}
