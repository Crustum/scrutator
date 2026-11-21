<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Cake\Collection\CollectionInterface;
use Cake\Core\Configure;
use Cake\Routing\Route\Route as CakeRoute;
use Cake\Routing\Router;
use Crustum\Scrutator\Component\Route as RouteComponent;
use Crustum\Scrutator\Component\Validator;
use Crustum\Scrutator\Support\Config;
use Crustum\Scrutator\Support\Ignores;
use ReflectionClass;

/**
 * Cake router collector.
 *
 * Reads connected Cake routes: route defaults are the only URL-default
 * source (Cake has no `URL::defaults` equivalent; middleware request
 * attributes exist only at runtime), ignored controllers and routes are
 * filtered, and responses come from the response and form collectors.
 */
class Route extends Collector
{
    /**
     * @var list<string>
     */
    protected array $ignoreNames = [];

    /**
     * @var list<string>
     */
    protected array $ignoreUrls = [];

    /**
     * @param \Crustum\Scrutator\Collector\Response $responseCollector Response collector
     * @param \Crustum\Scrutator\Collector\Form $formCollector Form collector
     */
    public function __construct(
        protected Response $responseCollector,
        protected Form $formCollector,
    ) {
        $ignoreNames = Config::get('routes.ignore_names', []);
        $ignoreUrls = Config::get('routes.ignore_urls', []);
        $this->ignoreNames = is_array($ignoreNames) ? array_values($ignoreNames) : [];
        $this->ignoreUrls = is_array($ignoreUrls) ? array_values($ignoreUrls) : [];
    }

    /**
     * Collect route components from the connected Cake routes.
     *
     * Cake collections are lazy generators, so the run materializes before
     * returning and repeated traversals keep working.
     *
     * @return \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\Route> Collected route components
     */
    public function collect(): CollectionInterface
    {
        $this->formCollector->setAppPaths(...$this->appPaths);
        $this->formCollector->setBasePaths(...$this->basePaths);

        /** @var list<\Crustum\Scrutator\Component\Route> $mapped */
        $mapped = collection(Router::routes())
            ->filter($this->filterRoute(...))
            ->map($this->mapToRoute(...))
            ->map($this->resolveResponses(...))
            ->toList();

        return collection($mapped);
    }

    /**
     * @param \Cake\Routing\Route\Route $route Route
     * @return bool
     */
    protected function filterRoute(CakeRoute $route): bool
    {
        $name = $route->options['_name'] ?? null;

        if (is_string($name) && $name !== '' && $this->ignoreNames !== [] && $this->matchesAny($this->ignoreNames, $name)) {
            return false;
        }

        if ($this->actionIsMarkedIgnored($route)) {
            return false;
        }

        return $this->ignoreUrls === [] || !$this->matchesAny($this->ignoreUrls, $route->template);
    }

    /**
     * @param list<string> $patterns Patterns
     * @param string $value Value
     * @return bool
     */
    protected function matchesAny(array $patterns, string $value): bool
    {
        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param \Cake\Routing\Route\Route $route Route
     * @return bool
     */
    protected function actionIsMarkedIgnored(CakeRoute $route): bool
    {
        $controller = $route->defaults['controller'] ?? null;

        if (!is_string($controller) || $controller === '' || !class_exists(ltrim($controller, '\\'))) {
            return false;
        }

        $reflection = new ReflectionClass(ltrim($controller, '\\'));

        if (Ignores::marked($reflection)) {
            return true;
        }

        $method = $route->defaults['action'] ?? null;

        return is_string($method)
            && $method !== ''
            && $reflection->hasMethod($method)
            && Ignores::marked($reflection->getMethod($method));
    }

    /**
     * @param \Crustum\Scrutator\Component\Route $route Route component
     * @return \Crustum\Scrutator\Component\Route
     */
    protected function resolveResponses(RouteComponent $route): RouteComponent
    {
        $route->setPossibleResponses(
            array_map(
                fn($response): mixed => is_string($response) ? InertiaComponents::getComponent($response) : $response,
                $route->possibleResponses(),
            ),
        );

        return $route;
    }

    /**
     * @param \Cake\Routing\Route\Route $route Route
     * @return \Crustum\Scrutator\Component\Route
     */
    protected function mapToRoute(CakeRoute $route): RouteComponent
    {
        [$forcedScheme, $forcedRoot] = $this->forcedUrl();

        $component = new RouteComponent($route, $this->routeDefaults($route), $forcedScheme, $forcedRoot);

        $component->setBasePaths(...$this->basePaths)->setAppPaths(...$this->appPaths);

        $action = [
            'controller' => $this->controllerClass($route),
            'action' => $this->controllerMethod($route),
        ];

        $requestValidator = $this->formCollector->getValidator($action);

        if ($requestValidator instanceof Validator) {
            $component->setRequestValidator($requestValidator);
        }

        $component->setPossibleResponses(
            $this->responseCollector->parseResponse($action),
        );

        return $component;
    }

    /**
     * Route defaults minus the framework keys.
     *
     * Only declared defaults are URL defaults: placeholders carrying one are
     * optional, and the value is what URL generation fills in.
     *
     * @param \Cake\Routing\Route\Route $route Route
     * @return array<string, mixed>
     */
    protected function routeDefaults(CakeRoute $route): array
    {
        $defaults = [];

        foreach ($route->defaults as $key => $value) {
            if (!is_string($key) || str_starts_with($key, '_')) {
                continue;
            }

            $defaults[$key] = $value;
        }

        return $defaults;
    }

    /**
     * @param \Cake\Routing\Route\Route $route Route
     * @return string|null
     */
    protected function controllerClass(CakeRoute $route): ?string
    {
        $controller = $route->defaults['controller'] ?? null;

        return is_string($controller) && $controller !== '' ? $controller : null;
    }

    /**
     * @param \Cake\Routing\Route\Route $route Route
     * @return string|null
     */
    protected function controllerMethod(CakeRoute $route): ?string
    {
        $method = $route->defaults['action'] ?? null;

        return is_string($method) && $method !== '' ? $method : null;
    }

    /**
     * Forced scheme with :// suffix and forced root from configuration.
     *
     * @return array{0: string|null, 1: string|null}
     */
    protected function forcedUrl(): array
    {
        $forcedRoot = Configure::read('Scrutator.forceRootUrl');

        if (!is_string($forcedRoot) || $forcedRoot === '') {
            return [null, null];
        }

        $parts = parse_url($forcedRoot) ?: [];

        $scheme = isset($parts['scheme']) ? $parts['scheme'] . '://' : null;

        return [$scheme, $forcedRoot];
    }
}
