<?php
declare(strict_types=1);

namespace TestApp\Controller;

use TestApp\Model\Entity\User;

/**
 * Model binding scan target.
 */
class ModelBindingController
{
    /**
     * Show a user resolved from the route.
     *
     * @param \TestApp\Model\Entity\User $user User
     * @return void
     */
    public function show(User $user): void
    {
    }
}
