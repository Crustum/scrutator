<?php
declare(strict_types=1);

use Cake\Routing\RouteBuilder;

/**
 * Scrutator plugin routes.
 *
 * @var \Cake\Routing\RouteBuilder $routes
 */
$routes->plugin(
    'Crustum/Scrutator',
    ['path' => '/scrutator'],
    function (RouteBuilder $builder): void {
        $builder->fallbacks();
    }
);
