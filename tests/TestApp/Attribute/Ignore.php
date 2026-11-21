<?php
declare(strict_types=1);

namespace TestApp\Attribute;

use Attribute;
use Crustum\Investigator\Contract\Ignored;

/**
 * Marks a declaration to leave out of generated output.
 */
#[Attribute(Attribute::TARGET_ALL)]
class Ignore implements Ignored
{
}
