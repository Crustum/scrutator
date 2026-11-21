<?php
declare(strict_types=1);

namespace TestApp\Controller;

/**
 * Invokable controller with an extra action.
 */
class InvokablePlusController
{
    /**
     * Handle the request.
     *
     * @return void
     */
    public function __invoke(): void
    {
    }

    /**
     * Store a record.
     *
     * @return void
     */
    public function store(): void
    {
    }
}
