<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Support;

use Closure;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Debug\Debug;

/**
 * Route action analysis through the investigator.
 *
 * Consuming collectors provide `$this->analyzer` (an investigator analyzer).
 * Actions carry the Cake shape (`controller` class name plus `action` method);
 * closures and anything unresolvable yield null.
 */
trait AnalyzesRoutesTrait
{
    /**
     * Analyze the controller method behind a route action.
     *
     * @param array<string, mixed> $action Route action
     * @return \Crustum\Investigator\Analyzed\MethodResult|null
     */
    protected function analyzeRoute(array $action): ?MethodResult
    {
        $controller = $action['controller'] ?? null;
        $method = $action['action'] ?? null;

        if ($controller instanceof Closure || $method instanceof Closure) {
            return null;
        }

        if (!is_string($controller) || !is_string($method) || !class_exists($controller)) {
            return null;
        }

        $analyzed = $this->analyzer->analyzeClass($controller)->result();

        if (!$analyzed instanceof ClassLikeResult || !$analyzed->hasMethod($method)) {
            Debug::log("Method `{$method}` not found in class `{$controller}`");

            return null;
        }

        return $analyzed->getMethod($method);
    }
}
