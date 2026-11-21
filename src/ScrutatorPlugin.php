<?php
declare(strict_types=1);

namespace Crustum\Scrutator;

use Cake\Console\CommandCollection;
use Cake\Core\BasePlugin;
use Cake\Core\Configure;
use Cake\Core\ContainerInterface;
use Cake\Core\PluginApplicationInterface;
use Cake\Http\MiddlewareQueue;
use Cake\Routing\RouteBuilder;
use Crustum\Broadcasting\Broadcaster\BroadcasterInterface;
use Crustum\Broadcasting\Broadcasting;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\Analyzer\ArrayableResolver;
use Crustum\Investigator\InvestigatorPlugin;
use Crustum\Investigator\Reflector\Reflector;
use Crustum\Investigator\Support\Markers;
use Crustum\Scrutator\Collector\BroadcastChannel;
use Crustum\Scrutator\Collector\BroadcastEvent;
use Crustum\Scrutator\Collector\ControllerAction;
use Crustum\Scrutator\Collector\Entity;
use Crustum\Scrutator\Collector\Enum;
use Crustum\Scrutator\Collector\EnvironmentVariable;
use Crustum\Scrutator\Collector\Form;
use Crustum\Scrutator\Collector\InertiaSharedData;
use Crustum\Scrutator\Collector\Response;
use Crustum\Scrutator\Collector\Route;
use Crustum\Scrutator\Support\Ignores;
use Override;

/**
 * Plugin for Crustum/Scrutator
 */
class ScrutatorPlugin extends BasePlugin
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function bootstrap(PluginApplicationInterface $app): void
    {
        parent::bootstrap($app);

        if (!Configure::check('Scrutator')) {
            if (file_exists(CONFIG . 'scrutator.php')) {
                Configure::load('scrutator', 'default');
            } elseif (file_exists($this->getConfigPath() . 'scrutator.php')) {
                Configure::load('Crustum/Scrutator.scrutator', 'default', false);
            }
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function routes(RouteBuilder $routes): void
    {
        parent::routes($routes);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        return $middlewareQueue;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function console(CommandCollection $commands): CommandCollection
    {
        return parent::console($commands);
    }

    /**
     * Register the collector engine services.
     *
     * The investigator graph (analyzer, resolvers) is shared, then every
     * collector is wired explicitly: the Cake container does not autowire.
     * Ignore-marker conditions resolve through Cake configuration, so the
     * resolver is registered wherever the graph is built.
     *
     * @param \Cake\Core\ContainerInterface $container Application container
     * @return void
     */
    #[Override]
    public function services(ContainerInterface $container): void
    {
        (new InvestigatorPlugin())->services($container);

        Markers::registerConditionResolver(Ignores::evaluate(...));

        $container->addShared(Response::class)
            ->addArgument(Analyzer::class)
            ->addArgument(ArrayableResolver::class);
        $container->addShared(Form::class)
            ->addArgument(Analyzer::class);
        $container->addShared(Route::class)
            ->addArgument(Response::class)
            ->addArgument(Form::class);
        $container->addShared(Enum::class);
        $container->addShared(Entity::class)
            ->addArgument(Analyzer::class);
        $container->addShared(BroadcastEvent::class)
            ->addArgument(Analyzer::class);
        $container->addShared(ControllerAction::class)
            ->addArgument(Analyzer::class)
            ->addArgument(Reflector::class);
        $container->addShared(InertiaSharedData::class)
            ->addArgument(Analyzer::class);
        $container->addShared(EnvironmentVariable::class);
        $container->addShared(BroadcastChannel::class)
            ->addArgument(BroadcasterInterface::class);
        $container->add(BroadcasterInterface::class, fn(): BroadcasterInterface => Broadcasting::get());
        $container->addShared(Scrutator::class, fn(): Scrutator => new Scrutator($container));
    }
}
