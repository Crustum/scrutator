<?php
declare(strict_types=1);

namespace TestApp\Model\Entity;

use Cake\ORM\Entity;
use TestApp\Attribute\Ignore;

/**
 * Ignored secret model scan target.
 */
#[Ignore]
class SecretModel extends Entity
{
}
