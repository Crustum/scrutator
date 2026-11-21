<?php
declare(strict_types=1);

namespace Crustum\Scrutator;

use Cake\Core\ContainerInterface;
use Crustum\Scrutator\Collector\BroadcastChannel as BroadcastChannelCollector;
use Crustum\Scrutator\Collector\BroadcastEvent as BroadcastEventCollector;
use Crustum\Scrutator\Collector\ControllerAction as ControllerActionCollector;
use Crustum\Scrutator\Collector\Entity as EntityCollector;
use Crustum\Scrutator\Collector\Enum as EnumCollector;
use Crustum\Scrutator\Collector\EnvironmentVariable as EnvironmentVariableCollector;
use Crustum\Scrutator\Collector\Form as FormCollector;
use Crustum\Scrutator\Collector\InertiaSharedData as InertiaSharedDataCollector;
use Crustum\Scrutator\Collector\Route as RouteCollector;
use Crustum\Scrutator\Support\HasPathsTrait;
use UnexpectedValueException;

/**
 * Scrutator engine.
 *
 * Consumer applications register per-item and per-collection callbacks and run
 * them with `walk()`, which resolves every collector from the Cake container
 * so the same shared graph serves the whole run.
 */
class Scrutator
{
    use HasPathsTrait;

    /**
     * Per-item callbacks keyed by collector class.
     *
     * @var array<class-string<\Crustum\Scrutator\Collector\Collector>, list<callable>>
     */
    protected array $callbacks = [];

    /**
     * Per-collection callbacks keyed by collector class.
     *
     * @var array<class-string<\Crustum\Scrutator\Collector\Collector>, list<callable>>
     */
    protected array $collectionCallbacks = [];

    /**
     * @param \Cake\Core\ContainerInterface $container Container resolving collectors
     */
    public function __construct(protected ContainerInterface $container)
    {
    }

    /**
     * Register a callback to be called when a route is found.
     *
     * @param callable(\Crustum\Scrutator\Component\Route): void $callback Route callback
     * @return void
     */
    public function onRoute(callable $callback): void
    {
        $this->addCallback(RouteCollector::class, $callback);
    }

    /**
     * Register a callback to be called when the entire collection of routes is found.
     *
     * @param callable(\Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\Route>): void $callback Routes callback
     * @return void
     */
    public function onRoutes(callable $callback): void
    {
        $this->addCollectionCallback(RouteCollector::class, $callback);
    }

    /**
     * Register a callback to be called when a controller action is found.
     *
     * @param callable(\Crustum\Scrutator\Component\ControllerAction): void $callback Controller action callback
     * @return void
     */
    public function onControllerAction(callable $callback): void
    {
        $this->addCallback(ControllerActionCollector::class, $callback);
    }

    /**
     * Register a callback to be called when the entire collection of controller actions is found.
     *
     * @param callable(\Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\ControllerAction>): void $callback Controller actions callback
     * @return void
     */
    public function onControllerActions(callable $callback): void
    {
        $this->addCollectionCallback(ControllerActionCollector::class, $callback);
    }

    /**
     * Register a callback to be called when an entity is found.
     *
     * @param callable(\Crustum\Scrutator\Component\Entity): void $callback Entity callback
     * @return void
     */
    public function onEntity(callable $callback): void
    {
        $this->addCallback(EntityCollector::class, $callback);
    }

    /**
     * Register a callback to be called when the entire collection of entities is found.
     *
     * @param callable(\Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\Entity>): void $callback Entities callback
     * @return void
     */
    public function onEntities(callable $callback): void
    {
        $this->addCollectionCallback(EntityCollector::class, $callback);
    }

    /**
     * Register a callback to be called when an enum is found.
     *
     * @param callable(\Crustum\Scrutator\Component\Enum): void $callback Enum callback
     * @return void
     */
    public function onEnum(callable $callback): void
    {
        $this->addCallback(EnumCollector::class, $callback);
    }

    /**
     * Register a callback to be called when the entire collection of enums is found.
     *
     * @param callable(\Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\Enum>): void $callback Enums callback
     * @return void
     */
    public function onEnums(callable $callback): void
    {
        $this->addCollectionCallback(EnumCollector::class, $callback);
    }

    /**
     * Register a callback to be called when a broadcast event is found.
     *
     * @param callable(\Crustum\Scrutator\Component\BroadcastEvent): void $callback Broadcast event callback
     * @return void
     */
    public function onBroadcastEvent(callable $callback): void
    {
        $this->addCallback(BroadcastEventCollector::class, $callback);
    }

    /**
     * Register a callback to be called when the entire collection of broadcast events is found.
     *
     * @param callable(\Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\BroadcastEvent>): void $callback Broadcast events callback
     * @return void
     */
    public function onBroadcastEvents(callable $callback): void
    {
        $this->addCollectionCallback(BroadcastEventCollector::class, $callback);
    }

    /**
     * Register a callback to be called when a broadcast channel is found.
     *
     * @param callable(\Crustum\Scrutator\Component\BroadcastChannel): void $callback Broadcast channel callback
     * @return void
     */
    public function onBroadcastChannel(callable $callback): void
    {
        $this->addCallback(BroadcastChannelCollector::class, $callback);
    }

    /**
     * Register a callback to be called when the entire collection of broadcast channels is found.
     *
     * @param callable(\Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\BroadcastChannel>): void $callback Broadcast channels callback
     * @return void
     */
    public function onBroadcastChannels(callable $callback): void
    {
        $this->addCollectionCallback(BroadcastChannelCollector::class, $callback);
    }

    /**
     * Register a callback to be called when an environment variable is found.
     *
     * @param callable(\Crustum\Scrutator\Component\EnvironmentVariable): void $callback Environment variable callback
     * @return void
     */
    public function onEnvironmentVariable(callable $callback): void
    {
        $this->addCallback(EnvironmentVariableCollector::class, $callback);
    }

    /**
     * Register a callback to be called when the entire collection of environment variables is found.
     *
     * @param callable(\Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\EnvironmentVariable>): void $callback Environment variables callback
     * @return void
     */
    public function onEnvironmentVariables(callable $callback): void
    {
        $this->addCollectionCallback(EnvironmentVariableCollector::class, $callback);
    }

    /**
     * Register a callback to be called when inertia shared data is found.
     *
     * @param callable(\Crustum\Scrutator\Component\InertiaSharedData): void $callback Shared data callback
     * @return void
     */
    public function onInertiaSharedData(callable $callback): void
    {
        $this->addCallback(InertiaSharedDataCollector::class, $callback);
    }

    /**
     * Register a callback to be called with all form validators.
     *
     * Validators arrive keyed by form class, since the class name carries
     * the namespace the converter groups by. Per-item callbacks cannot
     * carry it, so only the collection hook exists.
     *
     * @param callable(\Cake\Collection\CollectionInterface<class-string, \Crustum\Scrutator\Component\Validator>): void $callback Form validators callback
     * @return void
     */
    public function onFormValidators(callable $callback): void
    {
        $this->addCollectionCallback(FormCollector::class, $callback);
    }

    /**
     * Walk the collectors and run the registered callbacks.
     *
     * @return void
     */
    public function walk(): void
    {
        foreach ($this->callbacks as $collector => $callbacks) {
            $this->collector($collector)
                ->setBasePaths(...$this->basePaths)
                ->setAppPaths(...$this->appPaths)
                ->run($callbacks);
        }

        foreach ($this->collectionCallbacks as $collector => $callbacks) {
            $this->collector($collector)
                ->setBasePaths(...$this->basePaths)
                ->setAppPaths(...$this->appPaths)
                ->runOnCollection($callbacks);
        }
    }

    /**
     * Resolve a collector from the container.
     *
     * @param class-string<\Crustum\Scrutator\Collector\Collector> $collector Collector class name
     * @return \Crustum\Scrutator\Collector\Collector Collector
     */
    protected function collector(string $collector): Collector\Collector
    {
        $resolved = $this->container->get($collector);

        if (!$resolved instanceof Collector\Collector) {
            throw new UnexpectedValueException(sprintf('Collector `%s` did not resolve to a collector.', $collector));
        }

        return $resolved;
    }

    /**
     * Register a per-item callback for a collector.
     *
     * @param class-string<\Crustum\Scrutator\Collector\Collector> $type Collector class name
     * @param callable $callback Item callback
     * @return void
     */
    protected function addCallback(string $type, callable $callback): void
    {
        $this->callbacks[$type] ??= [];
        $this->callbacks[$type][] = $callback;
    }

    /**
     * Register a per-collection callback for a collector.
     *
     * @param class-string<\Crustum\Scrutator\Collector\Collector> $type Collector class name
     * @param callable $callback Collection callback
     * @return void
     */
    protected function addCollectionCallback(string $type, callable $callback): void
    {
        $this->collectionCallbacks[$type] ??= [];
        $this->collectionCallbacks[$type][] = $callback;
    }
}
