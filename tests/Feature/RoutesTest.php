<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Crustum\Scrutator\Component\Route;
use Crustum\Scrutator\Support\RouteParameter;
use Crustum\Scrutator\Support\Verb;
use TestApp\Controller\HomeController;
use TestApp\Controller\InvokableController;
use TestApp\Controller\PostController;

beforeEach(function (): void {
    scrutatorResetState();

    $this->collector = scrutatorRoutesCollector();
    $this->routes = $this->collector->collect();
});

describe('route collection', function (): void {
    it('collects routes from the application', function (): void {
        expect($this->routes)->not->toBeEmpty();
    });
});

describe('named routes', function (): void {
    it('captures route names correctly', function (): void {
        $homeRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'home')->first();
        $dashboardRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'dashboard')->first();

        expect($homeRoute)->not->toBeNull();
        expect($dashboardRoute)->not->toBeNull();
    });

    it('returns null for unnamed routes', function (): void {
        $invokableRoute = $this->routes->filter(
            fn(Route $r): bool => str_contains($r->uri(), 'invokable-controller') && !str_contains($r->uri(), 'plus'),
        )->first();

        expect($invokableRoute->name())->toBeNull();
    });

    it('handles namespaced route names', function (): void {
        $packageRoute = $this->routes->filter(fn(Route $r): bool => str_contains($r->name() ?? '', 'my-package'))->first();

        expect($packageRoute)->not->toBeNull();
        expect($packageRoute->name())->toBe('namespaced.my-package.store');
    });

    it('returns null for generated route names', function (): void {
        $routes = $this->routes->filter(fn(Route $r): bool => str_starts_with($r->name() ?? '', 'generated::'));

        expect($routes)->toBeEmpty();
    });
});

describe('route methods/verbs', function (): void {
    it('captures GET routes', function (): void {
        $getRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.index')->first();
        $verbs = $getRoute->verbs();

        expect($verbs)->toHaveCount(1);
        expect($verbs->first())->toBeInstanceOf(Verb::class);
        expect($verbs->first()->actual)->toBe('get');
    });

    it('captures POST routes', function (): void {
        $postRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.store')->first();
        $verbs = $postRoute->verbs();

        expect($verbs->first()->actual)->toBe('post');
    });

    it('captures PATCH routes', function (): void {
        $patchRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.update')->first();
        $verbs = $patchRoute->verbs();

        expect($verbs->first()->actual)->toBe('patch');
    });

    it('captures DELETE routes', function (): void {
        $deleteRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.destroy')->first();
        $verbs = $deleteRoute->verbs();

        expect($verbs->first()->actual)->toBe('delete');
    });
});

describe('controller detection', function (): void {
    it('detects controller-based routes', function (): void {
        $controllerRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.index')->first();

        expect($controllerRoute->hasController())->toBeTrue();
        expect($controllerRoute->controller())->toBe('\\' . PostController::class);
    });

    it('detects closure-equivalent routes', function (): void {
        // Cake has no closure routes; the workbench closures map to TestApp HomeController actions.
        $homeRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'home')->first();

        expect($homeRoute->controller())->toBe('\\' . HomeController::class);
    });

    it('detects invokable controllers', function (): void {
        $invokableRoute = $this->routes->filter(
            fn(Route $r): bool => str_contains($r->uri(), 'invokable-controller') && !str_contains($r->uri(), 'plus'),
        )->first();

        expect($invokableRoute->hasInvokableController())->toBeTrue();
        expect($invokableRoute->controller())->toBe('\\' . InvokableController::class);
        expect($invokableRoute->method())->toBe('__invoke');
    });

    it('returns correct method name for controller actions', function (): void {
        $indexRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.index')->first();
        $showRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.show')->first();

        expect($indexRoute->method())->toBe('index');
        expect($showRoute->method())->toBe('show');
    });
});

describe('route parameters', function (): void {
    it('captures required route parameters', function (): void {
        $showRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.show')->first();
        $params = $showRoute->parameters();

        expect($params)->toHaveCount(1);
        expect($params->first())->toBeInstanceOf(RouteParameter::class);
        expect($params->first()->name)->toBe('post');
        expect($params->first()->optional)->toBeFalse();
    });

    it('captures optional route parameters', function (): void {
        $optionalRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'optional')->first();
        $params = $optionalRoute->parameters();

        expect($params)->toHaveCount(1);
        expect($params->first()->name)->toBe('parameter');
        expect($params->first()->optional)->toBeTrue();
    });

    it('handles multiple optional parameters', function (): void {
        $manyOptionalRoute = $this->routes->filter(fn(Route $r): bool => str_contains($r->uri(), 'many-optional'))->first();
        $params = $manyOptionalRoute->parameters();

        expect($params)->toHaveCount(3);
        expect($params->every(fn(RouteParameter $p): bool => $p->optional))->toBeTrue();
    });

    it('captures parameter placeholders', function (): void {
        $showRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.show')->first();
        $param = $showRoute->parameters()->first();

        expect($param->placeholder)->toBe('{post}');
    });

    it('captures optional parameter placeholders', function (): void {
        $optionalRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'optional')->first();
        $param = $optionalRoute->parameters()->first();

        expect($param->placeholder)->toBe('{parameter?}');
    });
});

describe('URL defaults from route defaults', function (): void {
    it('detects declared URL defaults', function (): void {
        $defaultsRoute = $this->routes->filter(
            fn(Route $r): bool => str_contains($r->uri(), 'with-defaults') && !str_contains($r->uri(), 'also'),
        )->first();
        $params = $defaultsRoute->parameters();
        $localeParam = $params->filter(fn(RouteParameter $p): bool => $p->name === 'locale')->first();

        expect($localeParam->optional)->toBeTrue();
        expect($localeParam->default)->toBe('en');
    });

    it('reads declared default values verbatim', function (): void {
        $quotedRoute = $this->routes->filter(fn(Route $r): bool => str_contains($r->uri(), 'with-quoted-defaults'))->first();
        $params = $quotedRoute->parameters();

        $defaults = $params->combine(
            fn(RouteParameter $p): string => $p->name,
            fn(RouteParameter $p): mixed => $p->default,
        )->toArray();

        expect($defaults['doubleQuoted'])->toBe('say "hi"');
        expect($defaults['singleQuoted'])->toBe("it's here");
        expect($defaults['escaped'])->toBe('it\'s "quoted"');
        expect($defaults['flag'])->toBe(1);
        expect($defaults['word'])->toBe('true');
    });

    it('handles mixed defaults and non-defaults', function (): void {
        $mixedRoute = $this->routes->filter(fn(Route $r): bool => str_contains($r->uri(), 'also'))->first();
        $params = $mixedRoute->parameters();

        $localeParam = $params->filter(fn(RouteParameter $p): bool => $p->name === 'locale')->first();
        $timezoneParam = $params->filter(fn(RouteParameter $p): bool => $p->name === 'timezone')->first();

        expect($localeParam->optional)->toBeTrue();
        expect($timezoneParam->optional)->toBeFalse();
    });
});

describe('route URIs', function (): void {
    it('generates correct URIs for simple routes', function (): void {
        $homeRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'home')->first();

        expect($homeRoute->uri())->toContain('/');
    });

    it('generates correct URIs for parameter routes', function (): void {
        $showRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.show')->first();

        expect($showRoute->uri())->toContain('{post}');
    });

    it('generates correct URIs for optional parameter routes', function (): void {
        $optionalRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'optional')->first();

        expect($optionalRoute->uri())->toContain('{parameter?}');
    });
});

describe('domain routes', function (): void {
    it('captures fixed domain routes', function (): void {
        $fixedDomainRoute = $this->routes->filter(fn(Route $r): bool => str_contains($r->uri(), 'fixed-domain'))->first();

        expect($fixedDomainRoute->domain())->toBe('example.test');
    });

    it('captures dynamic domain routes', function (): void {
        $dynamicDomainRoute = $this->routes->filter(fn(Route $r): bool => str_contains($r->uri(), 'dynamic-domain'))->first();
        $params = $dynamicDomainRoute->parameters();

        expect($dynamicDomainRoute->domain())->toBe('{domain}.au');
        expect($params->first()->name)->toBe('domain');
    });
});

describe('route controller path', function (): void {
    it('returns relative path for controller routes', function (): void {
        $postRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.index')->first();

        expect($postRoute->controllerPath())->toContain('PostController.php');
    });

    it('returns file path for closure-equivalent routes', function (): void {
        $homeRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'home')->first();
        $path = $homeRoute->controllerPath();

        expect($path)->toContain('.php');
    });
});

describe('explicit route key bindings', function (): void {
    it('detects explicit key bindings', function (): void {
        $editRoute = $this->routes->filter(
            fn(Route $r): bool => str_contains($r->uri(), 'keys') && str_contains($r->uri(), 'edit'),
        )->first();
        $params = $editRoute->parameters();
        $keyParam = $params->first();

        expect($keyParam->key)->toBe('uuid');
    });

    it('uses default key when not explicitly set', function (): void {
        $showRoute = $this->routes->filter(
            fn(Route $r): bool => str_contains($r->uri(), 'keys') && !str_contains($r->uri(), 'edit'),
        )->first();
        $params = $showRoute->parameters();
        $keyParam = $params->first();

        expect($keyParam->key)->toBeNull();
    });
});

describe('camelCase route model binding', function (): void {
    it('resolves model binding for camelCase controller parameters with snake_case route parameters', function (): void {
        $route = $this->routes->filter(fn(Route $r): bool => str_contains($r->uri(), 'audit-entries'))->first();
        $params = $route->parameters();
        $param = $params->first();

        expect($param->name)->toBe('audit_entry');
        expect($param->bound)->not->toBeNull();
    });
});

describe('controller method line numbers', function (): void {
    it('returns line number for controller methods', function (): void {
        $postRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.index')->first();

        expect($postRoute->methodLineNumber())->toBeGreaterThan(0);
    });
});

describe('APP_URL base path and port resolution', function (): void {
    afterEach(function (): void {
        Configure::delete('Scrutator.forceRootUrl');
    });

    it('prefixes URIs with the forced root base path', function (): void {
        Configure::write('Scrutator.forceRootUrl', 'http://localhost:8081/v2');

        $routes = scrutatorRoutesCollector()->collect();
        $postsRoute = $routes->filter(fn(Route $r): bool => $r->name() === 'posts.index')->first();

        expect($postsRoute->uri())->toContain('/v2/posts');
        expect($postsRoute->uri())->toBe('http://localhost:8081/v2/posts');
    });

    it('merges scheme and port from forcedRoot into explicit domain URIs', function (): void {
        Configure::write('Scrutator.forceRootUrl', 'https://localhost:8001');

        $routes = scrutatorRoutesCollector()->collect();

        $fixedDomainRoute = $routes->filter(fn(Route $r): bool => str_contains($r->uri(), 'fixed-domain'))->first();
        $defaultDomainRoute = $routes->filter(fn(Route $r): bool => str_contains($r->uri(), 'default-parameters-domain'))->first();

        expect($fixedDomainRoute->uri())->toBe('https://example.test:8001/fixed-domain/{param}');
        expect($defaultDomainRoute->uri())->toBe('https://{defaultDomain?}.au:8001/default-parameters-domain/{param}');
    });

    it('returns protocol-relative URIs for explicit domain routes when forced root has no port', function (): void {
        $fixedDomainRoute = $this->routes->filter(fn(Route $r): bool => str_contains($r->uri(), 'fixed-domain'))->first();
        $dynamicDomainRoute = $this->routes->filter(fn(Route $r): bool => str_contains($r->uri(), 'dynamic-domain'))->first();

        expect($fixedDomainRoute->uri())->toBe('//example.test/fixed-domain/{param}');
        expect($dynamicDomainRoute->uri())->toBe('//{domain}.au/dynamic-domain/{param}');

        expect($fixedDomainRoute->domain())->toBe('example.test');
        expect($dynamicDomainRoute->domain())->toBe('{domain}.au');
    });

    it('merges port from forced root into explicit domain URIs', function (): void {
        Configure::write('Scrutator.forceRootUrl', 'http://assets.localhost:8000');

        $routes = scrutatorRoutesCollector()->collect();
        $fixedDomainRoute = $routes->filter(fn(Route $r): bool => str_contains($r->uri(), 'fixed-domain'))->first();

        expect($fixedDomainRoute->uri())->toBe('http://example.test:8000/fixed-domain/{param}');
    });

    it('does not prefix when forced root has no path', function (): void {
        Configure::write('Scrutator.forceRootUrl', 'http://localhost');

        $routes = scrutatorRoutesCollector()->collect();
        $postsRoute = $routes->filter(fn(Route $r): bool => $r->name() === 'posts.index')->first();

        expect($postsRoute->uri())->toBe('http://localhost/posts');
    });
});

describe('dot namespace', function (): void {
    it('returns dot-separated namespace for controllers', function (): void {
        $postRoute = $this->routes->filter(fn(Route $r): bool => $r->name() === 'posts.index')->first();

        expect($postRoute->dotNamespace())->toBe('TestApp.Controller.PostController');
    });
});
