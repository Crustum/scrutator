<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Cake\Core\Container;
use Cake\Core\ContainerInterface;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\Analyzer\ArrayableResolver;
use Crustum\Investigator\InvestigatorPlugin;
use Crustum\Investigator\Reflector\Reflector;
use Crustum\Investigator\Support\Markers;
use Crustum\Scrutator\Collector\Form;
use Crustum\Scrutator\Collector\Response;
use Crustum\Scrutator\Collector\Route;
use Crustum\Scrutator\ScrutatorPlugin;
use Crustum\Scrutator\Support\Ignores;
use Crustum\Scrutator\Support\Inventory;

/**
 * Pest bootstrap for the Scrutator plugin.
 *
 * Suite layout follows the ported Pest suite (`tests/Unit`, `tests/Feature`).
 *
 * Container-bound helpers resolve engine services through the plugin's own
 * `services()` wirings, the same graph the host application gets.
 */

/**
 * Build the plugin container the way the host application receives it.
 *
 * @return \Cake\Core\ContainerInterface
 */
function scrutatorContainer(): ContainerInterface
{
    $container = new Container();
    (new ScrutatorPlugin())->services($container);

    return $container;
}

/**
 * Absolute path to a fixture file inside `tests/TestApp`.
 *
 * @param string $path Fixture path relative to `tests/TestApp`
 * @return string
 */
function testAppPath(string $path = ''): string
{
    return APP . str_replace('/', DS, $path);
}

/**
 * Investigator analyzer built the way a host application receives it.
 *
 * Collector tests resolve analysis through this until the plugin container
 * in P5 takes over.
 *
 * @return \Crustum\Investigator\Analyzer\Analyzer
 */
function scrutatorAnalyzer(): Analyzer
{
    $container = new Container();
    (new InvestigatorPlugin())->services($container);

    return $container->get(Analyzer::class);
}

/**
 * Investigator reflector built the way a host application receives it.
 *
 * @return \Crustum\Investigator\Reflector\Reflector
 */
function scrutatorReflector(): Reflector
{
    $container = new Container();
    (new InvestigatorPlugin())->services($container);

    return $container->get(Reflector::class);
}

/**
 * Reset shared scan state between tests.
 *
 * Mirrors a fresh application boot: ignore-marker registrations, resolved
 * conditions, feature flags, and the file inventory are all cleared.
 *
 * @return void
 */
function scrutatorResetState(): void
{
    Markers::reset();
    Markers::registerConditionResolver(Ignores::evaluate(...));
    Configure::delete('features');
    Configure::delete('Scrutator.forceRootUrl');
    Inventory::flush();
}

/**
 * Routes collector wired the way the plugin container will wire it in P5.
 *
 * @return \Crustum\Scrutator\Collector\Route
 */
function scrutatorRoutesCollector(): Route
{
    $analyzer = scrutatorAnalyzer();

    $collector = new Route(
        new Response($analyzer, new ArrayableResolver($analyzer)),
        new Form($analyzer),
    );
    $collector->setAppPaths(testAppPath());
    $collector->setBasePaths(testAppPath());

    return $collector;
}
