<?php
declare(strict_types=1);

namespace TestApp\Controller;

/**
 * Disallowed method name scan target.
 */
class DisallowedMethodNameController
{
    /**
     * Handle the request with a reserved action name.
     *
     * @return void
     */
    public function delete(): void
    {
    }
}
