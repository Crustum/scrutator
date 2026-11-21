<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Test\Support;

use Cake\ORM\Table;

/**
 * Package table base living outside the scanned TestApp paths.
 *
 * Mirrors the upstream package-model fixture: scanned tables extending this
 * stop their chain here, which the inventory resolves through autoloading.
 */
class PackageTable extends Table
{
}
