<?php
declare(strict_types=1);

namespace TestApp\Http\Middleware;

use Cake\Http\ServerRequest;
use Crustum\InertiaCakephp\Middleware\InertiaMiddleware;

/**
 * Inertia shared data middleware with all errors.
 */
class HandleInertiaRequestsWithAllErrors extends InertiaMiddleware
{
    /**
     * Whether all errors are shared.
     *
     * @var bool
     */
    protected bool $withAllErrors = true;

    /**
     * Shared props for every page.
     *
     * @param \Cake\Http\ServerRequest $request Request
     * @return array<string, mixed>
     */
    public function share(ServerRequest $request): array
    {
        return [
            ...parent::share($request),
            'auth' => fn(): array => [
                'user' => $request->getAttribute('identity'),
            ],
        ];
    }
}
