<?php
declare(strict_types=1);

use Cake\Routing\Router;
use Crustum\Scrutator\Component\Route;
use Crustum\Scrutator\Support\RouteParameter;
use TestApp\Controller\UrlDefaultsController;

// These tests register their routes on demand, proving declared route
// defaults are the URL-default source however the route was connected.
// Cake has no `URL::defaults` equivalent: middleware request attributes
// exist only at runtime, so generation-time collection reads the route.
function localeParameter(string $uriFragment): RouteParameter
{
    $routes = scrutatorRoutesCollector()->collect();
    $route = $routes->filter(
        fn(Route $route): bool => str_contains($route->uri(), $uriFragment),
    )->first();
    $params = $route->parameters();

    return $params->filter(fn(RouteParameter $parameter): bool => $parameter->name === 'locale')->first();
}

function registerDefaultsRoute(string $uri, array $defaults = []): void
{
    $builder = Router::createRouteBuilder('/');

    $builder->connect(
        $uri,
        ['controller' => UrlDefaultsController::class, 'action' => 'onlyDefaults'] + $defaults,
        ['locale' => '[^/]+'],
    );
}

beforeEach(function (): void {
    scrutatorResetState();
});

afterEach(function (): void {
    Router::reload();

    require CONFIG . 'routes.php';

    scrutatorResetState();
});

it('resolves declared route defaults', function (): void {
    registerDefaultsRoute('/route-defaults/{locale}', ['locale' => 'en']);

    $locale = localeParameter('route-defaults');

    expect($locale->optional)->toBeTrue();
    expect($locale->default)->toBe('en');
});

it('leaves placeholders without defaults required', function (): void {
    registerDefaultsRoute('/no-defaults/{locale}');

    $locale = localeParameter('no-defaults');

    expect($locale->optional)->toBeFalse();
    expect($locale->default)->toBeNull();
});

it('prefers the route defaults over the compiled pattern', function (): void {
    registerDefaultsRoute('/precedence-defaults/{locale}', ['locale' => 'fr']);

    expect(localeParameter('precedence-defaults')->default)->toBe('fr');
});
