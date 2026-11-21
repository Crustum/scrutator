<?php
declare(strict_types=1);

use Cake\Routing\Route\Route as CakeRoute;
use Crustum\Scrutator\Component\Route as RouteComponent;

describe('Route verbs and matchUrl', function (): void {
    it('reads verbs from options when defaults lack _method', function (): void {
        $route = new CakeRoute(
            '/posts/{id}',
            ['controller' => 'Posts', 'action' => 'view'],
            ['_method' => 'POST', 'id' => '[0-9]+'],
        );
        $component = new RouteComponent($route, [], null, null);
        $verbs = $component->verbs()->map(fn($verb) => $verb->actual)->toList();
        expect($verbs)->toBe(['post']);
    });

    it('matches URLs via the router preserving inflection', function (): void {
        $route = new CakeRoute(
            '/demo/{param}',
            ['controller' => 'Demo', 'action' => 'view'],
            ['param' => '[a-z]+'],
        );
        $component = new RouteComponent($route, [], null, null);
        $url = $component->matchUrl(['controller' => 'Demo', 'action' => 'view', 'param' => '__viator0__']);
        expect($url)->not->toBeNull();
        expect($url)->toContain('__viator0__');
    });
});
