<?php
declare(strict_types=1);

use Cake\Routing\RouteBuilder;
use Cake\Routing\Router;
use TestApp\Controller\AnonymousMiddlewareController;
use TestApp\Controller\AuditEntryController;
use TestApp\Controller\DisallowedMethodNameController;
use TestApp\Controller\DomainController;
use TestApp\Controller\FormController;
use TestApp\Controller\HomeController;
use TestApp\Controller\InvokableController;
use TestApp\Controller\InvokablePlusController;
use TestApp\Controller\KeyController;
use TestApp\Controller\ModelBindingController;
use TestApp\Controller\Nested\NestedController;
use TestApp\Controller\OptionalController;
use TestApp\Controller\ParameterNameController;
use TestApp\Controller\PostController;
use TestApp\Controller\ResourceController;
use TestApp\Controller\TwoRoutesSameActionController;
use TestApp\Controller\UrlDefaultsController;

/**
 * TestApp routes mirroring the upstream workbench routes.
 *
 * Scan targets for the routes collector; loaded by
 * `tests/TestApp/config/bootstrap.php` after `Router::reload()`.
 * Upstream closure routes map to `HomeController` actions.
 */
$builder = Router::createRouteBuilder('/');

$builder->scope('/', function (RouteBuilder $routes): void {
    $routes->get('/', ['controller' => HomeController::class, 'action' => 'home'], 'home');

    $routes->get('/closure', ['controller' => HomeController::class, 'action' => 'closure']);

    $routes->get(
        '/invokable-controller',
        ['controller' => InvokableController::class, 'action' => '__invoke'],
    );
    $routes->get(
        '/invokable-plus-controller',
        ['controller' => InvokableController::class, 'action' => '__invoke'],
    );
    $routes->post(
        '/invokable-plus-controller',
        ['controller' => InvokablePlusController::class, 'action' => 'store'],
    );

    $routes->get('/posts', ['controller' => PostController::class, 'action' => 'index'], 'posts.index');
    $routes->get(
        '/posts/create',
        ['controller' => PostController::class, 'action' => 'create'],
        'posts.create',
    );
    $routes->post(
        '/posts',
        ['controller' => PostController::class, 'action' => 'store'],
        'posts.store',
    );
    $routes->get(
        '/posts/{post}',
        ['controller' => PostController::class, 'action' => 'show'],
        'posts.show',
    );
    $routes->get(
        '/posts/{post}/edit',
        ['controller' => PostController::class, 'action' => 'edit'],
        'posts.edit',
    );
    $routes->patch(
        '/posts/{post}',
        ['controller' => PostController::class, 'action' => 'update'],
        'posts.update',
    );
    $routes->delete(
        '/posts/{post}',
        ['controller' => PostController::class, 'action' => 'destroy'],
        'posts.destroy',
    );

    $routes->get(
        '/dashboard',
        ['controller' => HomeController::class, 'action' => 'dashboard'],
        'dashboard',
    );

    // Upstream registers a second `/` route also named `home`; Cake route
    // names are unique, so the duplicate keeps the route without the name.
    $routes->get('/', ['controller' => HomeController::class, 'action' => 'home']);

    // Optional placeholders carry a null default (making the group optional)
    // plus an explicit pattern, as Cake has no `{param?}` syntax.
    $routes->post(
        '/optional/{parameter}',
        ['controller' => OptionalController::class, 'action' => 'optional', 'parameter' => null],
        'optional',
    )->setPatterns(['parameter' => '[^/]+']);
    $routes->post(
        '/many-optional/{one}/{two}/{three}',
        [
            'controller' => OptionalController::class,
            'action' => 'manyOptional',
            'one' => null,
            'two' => null,
            'three' => null,
        ],
    )->setPatterns(['one' => '[^/]+', 'two' => '[^/]+', 'three' => '[^/]+']);

    $routes->post('/users/{user}', ['controller' => ModelBindingController::class, 'action' => 'show']);
    $routes->get(
        '/audit-entries/{audit_entry}',
        ['controller' => AuditEntryController::class, 'action' => 'show'],
    );

    // Declared route defaults are the only URL-default source: placeholders
    // carrying one are optional, and the value is what URL generation fills.
    $routes->post(
        '/with-defaults/{locale}',
        ['controller' => UrlDefaultsController::class, 'action' => 'onlyDefaults', 'locale' => 'en'],
    );
    $routes->post(
        '/with-defaults/{locale}/also/{timezone}',
        ['controller' => UrlDefaultsController::class, 'action' => 'mixedDefaults', 'locale' => 'en'],
    );
    $routes->post(
        '/with-quoted-defaults/{doubleQuoted}/{singleQuoted}/{escaped}/{flag}/{word}',
        [
            'controller' => UrlDefaultsController::class,
            'action' => 'quotedDefaults',
            'doubleQuoted' => 'say "hi"',
            'singleQuoted' => "it's here",
            'escaped' => 'it\'s "quoted"',
            'flag' => 1,
            'word' => 'true',
        ],
    );

    $routes->get('/keys/{key}', ['controller' => KeyController::class, 'action' => 'show']);
    $routes->get(
        '/keys/{key}/edit',
        ['controller' => KeyController::class, 'action' => 'edit', '_bindingFields' => ['key' => 'uuid']],
    )->setPatterns(['key' => '[0-9a-fA-F-]{36}']);

    $routes->get(
        '/parameter-names/{camelCase}/camel',
        ['controller' => ParameterNameController::class, 'action' => 'camel'],
    );
    $routes->get(
        '/parameter-names/{StudlyCase}/studly',
        ['controller' => ParameterNameController::class, 'action' => 'studly'],
    );
    $routes->get(
        '/parameter-names/{snake_case}/snake',
        ['controller' => ParameterNameController::class, 'action' => 'snake'],
    );
    $routes->get(
        '/parameter-names/{SCREAMING_SNAKE_CASE}/screaming-snake',
        ['controller' => ParameterNameController::class, 'action' => 'screamingSnake'],
    );

    $routes->get(
        '/fixed-domain/{param}',
        ['controller' => DomainController::class, 'action' => 'fixedDomain'],
    )->setHost('example.test');
    $routes->get(
        '/dynamic-domain/{param}',
        ['controller' => DomainController::class, 'action' => 'dynamicDomain'],
    )->setHost('{domain}.au');
    $routes->get(
        '/default-parameters-domain/{param}',
        ['controller' => DomainController::class, 'action' => 'defaultParametersDomain'],
    )->setHost('{defaultDomain?}.au');

    $routes->get(
        '/nested/controller',
        ['controller' => NestedController::class, 'action' => 'same'],
    );

    $routes->get(
        '/two-routes-one-action-1',
        ['controller' => TwoRoutesSameActionController::class, 'action' => 'same'],
    );
    $routes->get(
        '/two-routes-one-action-2',
        ['controller' => TwoRoutesSameActionController::class, 'action' => 'same'],
    );

    $routes->get(
        '/disallowed/delete',
        ['controller' => DisallowedMethodNameController::class, 'action' => 'delete'],
    );
    $routes->get(
        '/disallowed/404',
        ['controller' => DisallowedMethodNameController::class, 'action' => '404'],
        'disallowed.404',
    );

    $routes->get(
        '/anonymous-middleware',
        ['controller' => AnonymousMiddlewareController::class, 'action' => 'show'],
    );

    $routes->get(
        '/package-route',
        ['controller' => HomeController::class, 'action' => 'packageRoute'],
        'my-package::store',
    );

    $routes->get(
        '/resources/users/{user}',
        ['controller' => ResourceController::class, 'action' => 'show'],
        'resources.users.show',
    );
    $routes->get(
        '/resources/users',
        ['controller' => ResourceController::class, 'action' => 'index'],
        'resources.users.index',
    );
    $routes->get(
        '/resources/users/{user}/base',
        ['controller' => ResourceController::class, 'action' => 'showAsBase'],
        'resources.users.show-as-base',
    );
    $routes->get(
        '/resources/users/{user}/json-api',
        ['controller' => ResourceController::class, 'action' => 'jsonApi'],
        'resources.users.json-api',
    );
    $routes->get(
        '/resources/checkout',
        ['controller' => ResourceController::class, 'action' => 'summary'],
        'resources.checkout',
    );
    $routes->get(
        '/resources/plain',
        ['controller' => ResourceController::class, 'action' => 'plain'],
        'resources.plain',
    );

    $routes->post(
        '/forms/contact',
        ['controller' => FormController::class, 'action' => 'contact'],
        'forms.contact',
    );

    $routes->prefix('ApiV1', ['path' => '/api/v1', '_namePrefix' => 'api.v1.'], function (
        RouteBuilder $routes,
    ): void {
        $routes->get('/tasks', ['controller' => HomeController::class, 'action' => 'tasks'], 'tasks');

        $routes->prefix(
            'TaskStatus',
            ['path' => '/tasks/{task}/task-status', '_namePrefix' => 'task-status.'],
            function (RouteBuilder $routes): void {
                $routes->get(
                    '/',
                    ['controller' => HomeController::class, 'action' => 'taskStatusIndex'],
                    'index',
                );
            },
        );
    });
});
