<?php
declare(strict_types=1);

namespace TestApp\Http\Middleware;

use Cake\Http\ServerRequest;
use Crustum\InertiaCakephp\Middleware\InertiaMiddleware;
use TestApp\Attribute\Ignore;

/**
 * Inertia shared data middleware with ignored share.
 */
class HandleInertiaRequestsWithMarkedShare extends InertiaMiddleware
{
    /**
     * Secret shared props excluded from generated output.
     *
     * @param \Cake\Http\ServerRequest $request Request
     * @return array<string, mixed>
     */
    #[Ignore]
    public function share(ServerRequest $request): array
    {
        return [
            'secret' => 'value',
        ];
    }
}
