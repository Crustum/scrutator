<?php
declare(strict_types=1);

namespace TestApp\Controller;

/**
 * Closure-equivalent page scan target.
 */
class HomeController
{
    /**
     * Render the home page.
     *
     * @return string
     */
    public function home(): string
    {
        return 'Home';
    }

    /**
     * Handle the closure probe route.
     *
     * @return string
     */
    public function closure(): string
    {
        return 'ok';
    }

    /**
     * Render the dashboard page.
     *
     * @return string
     */
    public function dashboard(): string
    {
        return 'Dashboard';
    }

    /**
     * Handle the package probe route.
     *
     * @return void
     */
    public function packageRoute(): void
    {
    }

    /**
     * List API tasks.
     *
     * @return string
     */
    public function tasks(): string
    {
        return 'ok';
    }

    /**
     * Show API task status.
     *
     * @return string
     */
    public function taskStatusIndex(): string
    {
        return 'ok';
    }
}
