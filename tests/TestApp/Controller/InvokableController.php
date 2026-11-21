<?php
declare(strict_types=1);

namespace TestApp\Controller;

/**
 * Invokable controller scan target.
 */
class InvokableController
{
    /**
     * Handle the request.
     *
     * @return void
     */
    public function __invoke(): void
    {
    }
}
