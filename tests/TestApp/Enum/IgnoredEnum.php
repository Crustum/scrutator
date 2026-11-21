<?php
declare(strict_types=1);

namespace TestApp\Enum;

use TestApp\Attribute\Ignore;

/**
 * Fully ignored enum scan target.
 */
#[Ignore]
enum IgnoredEnum: string
{
    case ONE = 'one';
    case TWO = 'two';
}
