<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Cake\Collection\CollectionInterface;
use Cake\Controller\Controller;
use Cake\Core\Configure;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\Reflector\Reflector;
use Crustum\Scrutator\Component\ControllerAction as ControllerActionComponent;
use Crustum\Scrutator\Support\Ignores;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Controller action collector.
 *
 * Fallback route templates (`{controller}/{action}`) never name a
 * controller, so the callable endpoints only exist once actions are paired
 * with templates downstream. This collector enumerates the action side:
 * every routable public method of every controller under the scanned
 * paths, with its URL parameters and analyzed HTTP verbs.
 */
class ControllerAction extends Collector
{
    /**
     * Base controller API, resolved once per process via reflection.
     *
     * Checked by name (not by declaring class): host `AppController`
     * overrides like `beforeFilter()` would otherwise leak into every
     * controller's actions. Reading `Cake\Controller\Controller` at
     * runtime keeps this correct across framework updates without a
     * hardcoded list.
     *
     * @var array<int, string>|null
     */
    protected static ?array $baseMethods = null;

    /**
     * @param \Crustum\Investigator\Analyzer\Analyzer $analyzer Analyzer reading action verbs
     * @param \Crustum\Investigator\Reflector\Reflector $reflector Reflector reading methods declared outside the controller file
     */
    public function __construct(protected Analyzer $analyzer, protected Reflector $reflector)
    {
    }

    /**
     * Collect action components from the scanned paths.
     *
     * @return \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\ControllerAction> Collected action components
     */
    public function collect(): CollectionInterface
    {
        $components = [];
        foreach ($this->inventory()->classesExtending(Controller::class) as $class) {
            if (!class_exists($class)) {
                continue;
            }

            foreach ($this->actionsFor($class) as $component) {
                $components[] = $component;
            }
        }

        return collection($components);
    }

    /**
     * Public method names of the framework base controller.
     *
     * @return array<int, string>
     */
    protected static function baseControllerMethods(): array
    {
        self::$baseMethods ??= array_map(
            static fn(ReflectionMethod $method): string => $method->getName(),
            (new ReflectionClass(Controller::class))->getMethods(ReflectionMethod::IS_PUBLIC),
        );

        return self::$baseMethods;
    }

    /**
     * Extract actions from one controller class.
     *
     * @param class-string $class Controller class name
     * @return list<\Crustum\Scrutator\Component\ControllerAction> Action components
     */
    protected function actionsFor(string $class): array
    {
        $reflection = new ReflectionClass($class);
        if ($reflection->isAbstract() || !$reflection->isSubclassOf(Controller::class)) {
            return [];
        }

        if (Ignores::marked($reflection)) {
            return [];
        }

        $classShort = $reflection->getShortName();
        if (str_ends_with($classShort, 'AppController')) {
            return [];
        }

        [$plugin, $prefix, $short] = $this->splitNamespace($reflection->getNamespaceName(), substr($classShort, 0, -strlen('Controller')));

        $actions = [];
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($this->isSkipped($method) || Ignores::marked($method)) {
                continue;
            }

            [$params, $optionalParams] = $this->methodParams($method);
            $file = $method->getFileName();
            $line = $method->getStartLine();
            if ($file === false || $line === false) {
                continue;
            }

            $component = new ControllerActionComponent(
                $class,
                $method->getName(),
                $short,
                $plugin,
                $prefix,
                $params,
                $optionalParams,
                $this->actionVerbs($class, $method),
                $line,
            );
            $component->setFilePath($file);
            $actions[] = $component;
        }

        return $actions;
    }

    /**
     * Split a controller namespace into plugin, prefix, and short name.
     *
     * Plugin controllers always live under `{Plugin}\Controller`, so the
     * head before that segment names the plugin (`/`-separated) while the
     * tail names the prefix. The host app namespace never leaks a plugin.
     *
     * @param string $namespace Controller namespace
     * @param string $short Short controller name
     * @return array{0: string|null, 1: string|null, 2: string} Plugin, prefix, short name
     */
    protected function splitNamespace(string $namespace, string $short): array
    {
        $tail = null;
        if (str_ends_with($namespace, '\\Controller')) {
            $head = substr($namespace, 0, -strlen('\\Controller'));
        } else {
            $position = strpos($namespace, '\\Controller\\');
            if ($position === false) {
                return [null, null, $short];
            }

            $head = substr($namespace, 0, $position);
            $tail = str_replace('\\', '/', substr($namespace, $position + strlen('\\Controller\\')));
        }

        $appNamespace = (string)Configure::read('App.namespace', 'App');
        $plugin = $head === $appNamespace ? null : str_replace('\\', '/', $head);

        return [$plugin, $tail === '' ? null : $tail, $short];
    }

    /**
     * Check whether a method is not a routable action.
     *
     * @param \ReflectionMethod $method Action method reflection
     * @return bool
     */
    protected function isSkipped(ReflectionMethod $method): bool
    {
        $name = $method->getName();
        if (in_array($name, self::baseControllerMethods(), true)) {
            return true;
        }

        if ($method->isStatic() || str_starts_with($name, '_') || str_starts_with($name, '__')) {
            return true;
        }

        $declaring = $method->getDeclaringClass()->getName();

        return $declaring === Controller::class || str_starts_with($declaring, 'Cake\\');
    }

    /**
     * Split method parameters into required and optional URL parameters.
     *
     * Class-typed parameters are never URL parameters: the framework
     * resolves them from the request object (DTOs), the container (DI
     * services), or not at all — route placeholders are always strings.
     * Only builtin-typed and untyped parameters bind URL segments.
     *
     * @param \ReflectionMethod $method Action method reflection
     * @return array{0: array<int, string>, 1: array<int, string>}
     */
    protected function methodParams(ReflectionMethod $method): array
    {
        $params = [];
        $optionalParams = [];
        foreach ($method->getParameters() as $parameter) {
            if ($parameter->isVariadic()) {
                continue;
            }

            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $optionalParams[] = $parameter->getName();
            } else {
                $params[] = $parameter->getName();
            }
        }

        return [$params, $optionalParams];
    }

    /**
     * Read the uppercase HTTP verbs an action responds to.
     *
     * `allowMethod()` is restrictive (exactly those verbs); `is()` checks
     * are additive on top of GET. Unconstrained actions default to GET.
     *
     * Actions declared in a trait or a parent class have no entry in the
     * analyzed controller result; they are read from their own file through
     * the reflector, which exists for exactly that case.
     *
     * @param class-string $class Controller class name
     * @param \ReflectionMethod $method Action method reflection
     * @return array<int, string> Uppercased verbs, GET first when present
     */
    protected function actionVerbs(string $class, ReflectionMethod $method): array
    {
        $action = $method->getName();
        $resolved = null;
        $analyzed = $this->analyzer->analyzeClass($class)->result();
        if ($analyzed instanceof ClassLikeResult && $analyzed->hasMethod($action)) {
            $resolved = $analyzed->getMethod($action);
        }

        if (!$resolved instanceof MethodResult) {
            $resolved = $this->reflector->analyzedMethod($method);
        }

        if ($resolved instanceof MethodResult) {
            $verbs = array_map(strtoupper(...), $resolved->httpVerbs());
            if ($verbs === []) {
                return ['GET'];
            }

            if ($resolved->hasRestrictiveHttpVerbs()) {
                return array_values(array_unique($verbs));
            }

            return array_values(array_unique(array_merge(['GET'], $verbs)));
        }

        return ['GET'];
    }
}
