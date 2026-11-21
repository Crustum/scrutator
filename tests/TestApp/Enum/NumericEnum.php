<?php
declare(strict_types=1);

namespace TestApp\Enum;

/**
 * Numeric backed enum scan target.
 */
enum NumericEnum: int
{
    case ONE = 1;
    case TWO = 2;
}
