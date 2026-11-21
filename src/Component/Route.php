<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

use Cake\Collection\CollectionInterface;
use Cake\Core\Configure;
use Cake\Routing\Route\Route as CakeRoute;
use Cake\Utility\Inflector;
use Crustum\Scrutator\Support\HasPathsTrait;
use Crustum\Scrutator\Support\RouteParameter;
use Crustum\Scrutator\Support\Verb;
use ReflectionClass;
use ReflectionParameter;

/**
 * Route with its parameters, responses, and validators.
 */
class Route
{
    use HasPathsTrait;

    /**
     * @var list<string|\Crustum\Scrutator\Component\ResourceResponse|\Crustum\Scrutator\Component\JsonApiResponse|\Crustum\Scrutator\Component\InertiaResponse>
     */
    protected array $possibleResponses = [];

    /**
     * @var \Crustum\Scrutator\Component\Validator|null
     */
    protected ?Validator $requestValidator = null;

    /**
     * @var \Cake\Collection\CollectionInterface<array-key, mixed>|null
     */
    protected ?CollectionInterface $parameters = null;

    /**
     * @var string|null
     */
    protected ?string $resolvedUri = null;

    /**
     * @var string|null
     */
    protected ?string $resolvedControllerPath = null;

    /**
     * @var int|null
     */
    protected ?int $methodLineNumber = null;

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $parsedRoot = null;

    /**
     * @param \Cake\Routing\Route\Route $base Cake route
     * @param array<string, mixed> $paramDefaults Collected URL defaults by parameter name
     * @param string|null $forcedScheme Forced scheme with :// suffix
     * @param string|null $forcedRoot Forced root URL
     */
    public function __construct(
        protected CakeRoute $base,
        protected array $paramDefaults,
        protected ?string $forcedScheme,
        protected ?string $forcedRoot,
    ) {
    }

    /**
     * Underlying Cake route for template introspection.
     *
     * @return \Cake\Routing\Route\Route Cake route
     */
    public function base(): CakeRoute
    {
        return $this->base;
    }

    /**
     * Whether the route has a controller.
     *
     * @return bool
     */
    public function hasController(): bool
    {
        return $this->controller() !== '';
    }

    /**
     * Dot namespace for the controller.
     *
     * @return string
     */
    public function dotNamespace(): string
    {
        return str_replace('\\', '.', ltrim($this->controller(), '\\'));
    }

    /**
     * Whether the route points at an invokable controller.
     *
     * @return bool
     */
    public function hasInvokableController(): bool
    {
        return $this->method() === '__invoke';
    }

    /**
     * Action name for the route.
     *
     * @return string
     */
    public function actionName(): string
    {
        return $this->controller() . '@' . $this->method();
    }

    /**
     * Controller class name with a leading backslash.
     *
     * @return string
     */
    public function controller(): string
    {
        $controller = $this->base->defaults['controller'] ?? null;

        if (!is_string($controller) || $controller === '') {
            return '';
        }

        return '\\' . ltrim($controller, '\\');
    }

    /**
     * Controller action name.
     *
     * @return string
     */
    public function method(): string
    {
        $action = $this->base->defaults['action'] ?? null;

        return is_string($action) && $action !== '' ? $action : '__invoke';
    }

    /**
     * Route parameters.
     *
     * @return \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Support\RouteParameter>
     */
    public function parameters(): CollectionInterface
    {
        return $this->parameters ??= $this->resolveParameters();
    }

    /**
     * Possible responses.
     *
     * @return list<string|\Crustum\Scrutator\Component\ResourceResponse|\Crustum\Scrutator\Component\JsonApiResponse|\Crustum\Scrutator\Component\InertiaResponse>
     */
    public function possibleResponses(): array
    {
        return $this->possibleResponses;
    }

    /**
     * Request validator.
     *
     * @return \Crustum\Scrutator\Component\Validator|null
     */
    public function requestValidator(): ?Validator
    {
        return $this->requestValidator;
    }

    /**
     * HTTP verbs for the route.
     *
     * @return \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Support\Verb>
     */
    public function verbs(): CollectionInterface
    {
        $methods = $this->base->defaults['_method'] ?? $this->base->options['_method'] ?? ['GET'];

        return collection((array)$methods)->map(fn(string $method): Verb => new Verb($method));
    }

    /**
     * Whether any possible response renders an Inertia component.
     *
     * @return bool
     */
    public function hasInertiaResponses(): bool
    {
        foreach ($this->possibleResponses as $response) {
            if ($response instanceof InertiaResponse) {
                return true;
            }
        }

        return false;
    }

    /**
     * Set possible responses.
     *
     * @param list<string|\Crustum\Scrutator\Component\ResourceResponse|\Crustum\Scrutator\Component\JsonApiResponse|\Crustum\Scrutator\Component\InertiaResponse> $possibleResponses Responses
     * @return void
     */
    public function setPossibleResponses(array $possibleResponses): void
    {
        $this->possibleResponses = array_values(array_unique($possibleResponses, SORT_REGULAR));
    }

    /**
     * Set the request validator.
     *
     * @param \Crustum\Scrutator\Component\Validator $requestValidator Validator
     * @return void
     */
    public function setRequestValidator(Validator $requestValidator): void
    {
        $this->requestValidator = $requestValidator;
    }

    /**
     * Route URI with parameter placeholders.
     *
     * @return string
     */
    public function uri(): string
    {
        return $this->resolvedUri ??= $this->resolveUri();
    }

    /**
     * Route scheme with :// suffix.
     *
     * @return string|null
     */
    public function scheme(): ?string
    {
        if ($this->forcedRoot) {
            $parts = $this->getParsedRoot();

            if (isset($parts['scheme'])) {
                return $parts['scheme'] . '://';
            }
        }

        return $this->forcedScheme;
    }

    /**
     * Route domain.
     *
     * @return string|null
     */
    public function domain(): ?string
    {
        $host = $this->base->options['_host'] ?? null;

        if (is_string($host) && $host !== '') {
            return $host;
        }

        if ($this->forcedRoot) {
            $parts = $this->getParsedRoot();

            if (isset($parts['host'])) {
                $port = isset($parts['port']) ? ':' . $parts['port'] : '';

                return $parts['host'] . $port;
            }
        }

        return null;
    }

    /**
     * Route name, null when unnamed or generated.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        $name = $this->base->options['_name'] ?? null;

        if (!is_string($name) || $name === '') {
            return null;
        }

        if (str_ends_with($name, '.') || str_starts_with($name, 'generated::')) {
            return null;
        }

        if (str_contains($name, '::')) {
            return 'namespaced.' . str_replace('::', '.', $name);
        }

        return $name;
    }

    /**
     * Controller path relative to the scanned base paths.
     *
     * @return string
     */
    public function controllerPath(): string
    {
        return $this->resolvedControllerPath ??= $this->resolveControllerPath();
    }

    /**
     * Controller method line number.
     *
     * @return int
     */
    public function methodLineNumber(): int
    {
        return $this->methodLineNumber ??= $this->resolveMethodLineNumber();
    }

    /**
     * @return int
     */
    protected function resolveMethodLineNumber(): int
    {
        $controller = ltrim($this->controller(), '\\');

        if ($controller === '' || !class_exists($controller)) {
            return 0;
        }

        $reflection = new ReflectionClass($controller);

        if (!$reflection->hasMethod($this->method())) {
            return 0;
        }

        $line = $reflection->getMethod($this->method())->getStartLine();

        return is_int($line) ? $line : 0;
    }

    /**
     * @return string
     */
    protected function resolveControllerPath(): string
    {
        $controller = ltrim($this->controller(), '\\');

        if ($controller === '' || !class_exists($controller)) {
            return '[unknown]';
        }

        $file = (new ReflectionClass($controller))->getFileName();

        if (!is_string($file)) {
            return '[unknown]';
        }

        return $this->relativePath($file);
    }

    /**
     * Match a URL array against this route via the Cake router.
     *
     * Placeholder patterns would reject synthetic tokens, so matching runs
     * on a clone with those patterns stripped. `Route::match()` assumes GET
     * when `_method` is absent, so verb-less URLs are retried with the given
     * verbs and the route's own methods.
     *
     * @param array<array-key, mixed> $url URL array with synthetic tokens for action params
     * @param list<string> $verbs Candidate verbs in any case
     * @param list<string> $skipDefaults Default keys to ignore when matching (Viator passes synthetic tokens for defaulted placeholders, which never equal the configured default)
     * @return string|null Generated URL with tokens, null when unmatchable
     */
    public function matchUrl(array $url, array $verbs = [], array $skipDefaults = []): ?string
    {
        $matchRoute = clone $this->base;
        if (preg_match_all('/\{([A-Za-z0-9_]+)(\?)?\}/', '/' . ltrim($this->base->template, '/'), $matches)) {
            foreach ($matches[1] as $param) {
                unset($matchRoute->options[$param]);
            }
        }

        foreach ($skipDefaults as $name) {
            unset($matchRoute->defaults[$name]);
        }

        $generated = $matchRoute->match($url);
        if (is_string($generated) && $generated !== '') {
            return $generated;
        }

        $routeMethods = (array)($this->base->defaults['_method'] ?? $this->base->options['_method'] ?? []);
        $candidates = array_values(array_unique(array_map(
            strtoupper(...),
            [...$verbs, ...$routeMethods],
        )));
        foreach ($candidates as $verb) {
            $try = $matchRoute->match(['_method' => $verb] + $url);
            if (is_string($try) && $try !== '') {
                return $try;
            }
        }

        return null;
    }

    /**
     * @return string
     */
    protected function resolveUri(): string
    {
        $uri = '/' . ltrim($this->base->template, '/');

        foreach ($this->parameters() as $parameter) {
            $uri = str_replace('{' . $parameter->name . '}', $parameter->placeholder, $uri);
        }

        $basePath = $this->basePath();

        if ($basePath !== '') {
            $uri = '/' . trim($basePath, '/') . '/' . ltrim($uri, '/');
            $uri = str_replace('//', '/', $uri);
        }

        $domain = $this->domain();

        if ($domain !== null) {
            $uri = ($this->scheme() ?? '//') . $this->mergeDomainPort($domain) . $uri;
        }

        if ($uri !== '/') {
            $uri = rtrim($uri, '/');
        }

        return $uri;
    }

    /**
     * @return \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Support\RouteParameter>
     */
    protected function resolveParameters(): CollectionInterface
    {
        $signatureParams = $this->controllerMethodParameters();

        /** @var \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Support\RouteParameter> $parameters */
        $parameters = collection($this->placeholderNames())
            ->map(function (string $name) use ($signatureParams): RouteParameter {
                $clean = rtrim($name, '?');

                return new RouteParameter(
                    $clean,
                    $this->isOptional($name),
                    $this->bindingField($clean),
                    $this->paramDefaults[$clean] ?? null,
                    $signatureParams->filter(
                        fn(ReflectionParameter $parameter): bool => Inflector::underscore($parameter->getName()) === Inflector::underscore($clean),
                    )->first(),
                );
            });

        return $parameters;
    }

    /**
     * Explicit binding field for a placeholder, if the route declares one.
     *
     * @param string $name Placeholder name
     * @return string|null
     */
    protected function bindingField(string $name): ?string
    {
        $bindings = $this->base->defaults['_bindingFields'] ?? null;

        if (!is_array($bindings)) {
            return null;
        }

        $key = $bindings[$name] ?? null;

        return is_string($key) ? $key : null;
    }

    /**
     * Placeholder names from the path template and the host template.
     *
     * @return list<string>
     */
    protected function placeholderNames(): array
    {
        $names = [];

        $host = $this->base->options['_host'] ?? null;

        if (is_string($host)) {
            preg_match_all('#\{([a-zA-Z0-9_?]+)\}#', $host, $hostMatches);

            foreach ($hostMatches[1] as $hostName) {
                $names[] = $hostName;
            }
        }

        preg_match_all('#\{([a-zA-Z0-9_]+)\}#', $this->base->template, $matches);

        foreach ($matches[1] as $name) {
            $names[] = $name;
        }

        return array_values(array_unique($names));
    }

    /**
     * Whether a placeholder is optional.
     *
     * Host placeholders ending in `?` are optional by convention. Declared
     * route defaults make a placeholder optional as well. Otherwise the
     * compiled route is inspected: Cake marks optional placeholders with an
     * extra `?` quantifier pair, which is the only trace left after defaults
     * are stripped during compilation.
     *
     * @param string $name Placeholder name
     * @return bool
     */
    protected function isOptional(string $name): bool
    {
        if (str_ends_with($name, '?')) {
            return true;
        }

        if (array_key_exists($name, $this->paramDefaults)) {
            return true;
        }

        $pattern = $this->base->options[$name] ?? null;

        if (!is_string($pattern) || $pattern === '') {
            return false;
        }

        return str_contains($this->base->compile(), '(?P<' . $name . '>' . $pattern . ')?)?');
    }

    /**
     * Controller method parameters for model binding.
     *
     * @return \Cake\Collection\CollectionInterface<array-key, \ReflectionParameter>
     */
    protected function controllerMethodParameters(): CollectionInterface
    {
        $controller = ltrim($this->controller(), '\\');

        if ($controller === '' || !class_exists($controller)) {
            return collection([]);
        }

        $reflection = new ReflectionClass($controller);

        if (!$reflection->hasMethod($this->method())) {
            return collection([]);
        }

        /** @var \Cake\Collection\CollectionInterface<array-key, \ReflectionParameter> $parameters */
        $parameters = collection($reflection->getMethod($this->method())->getParameters());

        return $parameters;
    }

    /**
     * @return string
     */
    protected function basePath(): string
    {
        $parts = $this->getParsedRoot();

        if (!isset($parts['path'])) {
            return '';
        }

        $path = '/' . trim($parts['path'], '/');

        return $path === '/' ? '' : $path;
    }

    /**
     * @param string $domain Domain
     * @return string
     */
    protected function mergeDomainPort(string $domain): string
    {
        if (str_contains($domain, ':')) {
            return $domain;
        }

        $parts = $this->getParsedRoot();

        if (!isset($parts['port'])) {
            return $domain;
        }

        return $domain . ':' . $parts['port'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getParsedRoot(): array
    {
        if ($this->parsedRoot !== null) {
            return $this->parsedRoot;
        }

        $url = $this->forcedRoot ?: (string)Configure::read('App.fullBaseUrl', '');

        if ($url === '') {
            return $this->parsedRoot = [];
        }

        if (str_starts_with($url, '//')) {
            $url = 'http:' . $url;
        }

        return $this->parsedRoot = parse_url($url) ?: [];
    }

    /**
     * @param string $path Path
     * @return string
     */
    protected function relativePath(string $path): string
    {
        foreach ($this->basePaths as $basePath) {
            if (str_contains($path, $basePath)) {
                return str_replace(
                    DIRECTORY_SEPARATOR,
                    '/',
                    ltrim(str_replace($basePath, '', $path), DIRECTORY_SEPARATOR),
                );
            }
        }

        return str_replace(
            DIRECTORY_SEPARATOR,
            '/',
            ltrim($path, DIRECTORY_SEPARATOR),
        );
    }
}
