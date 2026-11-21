<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Support;

use RuntimeException;

/**
 * Thrown when an enum metadata value cannot be represented.
 */
class UnsupportedEnumMetaValue extends RuntimeException
{
}
