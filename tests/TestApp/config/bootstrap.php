<?php
declare(strict_types=1);

use Cake\Routing\Router;

/**
 * Test application bootstrap for Crustum/Scrutator.
 *
 * Loaded by `tests/bootstrap.php`. Rebuilds the router from the TestApp
 * routes mirroring the upstream workbench routes.
 */
Router::reload();

require __DIR__ . DS . 'routes.php';
