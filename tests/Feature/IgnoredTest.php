<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Cake\Routing\Router;
use Crustum\Scrutator\Collector\BroadcastEvent;
use Crustum\Scrutator\Collector\Entity;
use Crustum\Scrutator\Collector\Enum as EnumCollector;
use Crustum\Scrutator\Collector\InertiaSharedData;
use Crustum\Scrutator\Component\BroadcastEvent as BroadcastEventComponent;
use Crustum\Scrutator\Component\Entity as EntityComponent;
use Crustum\Scrutator\Component\Enum;
use Crustum\Scrutator\Component\Route as RouteComponent;
use TestApp\Controller\IgnoredController;
use TestApp\Controller\PartiallyIgnoredController;
use TestApp\Enum\ConditionalEnum;
use TestApp\Event\IgnoredEvent;
use TestApp\Event\MarkedBroadcastWithEvent;
use TestApp\Model\Entity\Post;
use TestApp\Model\Entity\SecretModel;
use TestApp\Model\Entity\Vault;

function registerIgnoredRoute(string $uri, string $controller, string $action, ?string $name = null): void
{
    $builder = Router::createRouteBuilder('/');

    $defaults = ['controller' => $controller, 'action' => $action];

    if ($name === null) {
        $builder->connect($uri, $defaults);
    } else {
        $builder->connect($uri, $defaults, ['_name' => $name]);
    }
}

beforeEach(function (): void {
    scrutatorResetState();
});

afterEach(function (): void {
    Router::reload();

    require CONFIG . 'routes.php';

    scrutatorResetState();
});

describe('routes', function (): void {
    it('drops routes handled by a marked controller', function (): void {
        registerIgnoredRoute('/ignored-controller', IgnoredController::class, 'index', 'ignored.index');

        $routes = scrutatorRoutesCollector()->collect();

        expect($routes->filter(fn(RouteComponent $route): bool => $route->name() === 'ignored.index')->first())
            ->toBeNull();
    });

    it('drops routes handled by a marked method but keeps its siblings', function (): void {
        registerIgnoredRoute('/partially-ignored/keep', PartiallyIgnoredController::class, 'keep', 'partial.keep');
        registerIgnoredRoute('/partially-ignored/hidden', PartiallyIgnoredController::class, 'hidden', 'partial.hidden');

        $routes = scrutatorRoutesCollector()->collect();

        expect($routes->filter(fn(RouteComponent $route): bool => $route->name() === 'partial.keep')->first())
            ->not->toBeNull();
        expect($routes->filter(fn(RouteComponent $route): bool => $route->name() === 'partial.hidden')->first())
            ->toBeNull();
    });
});

describe('entities', function (): void {
    it('carries a marker from an accessor defined in a trait', function (): void {
        $collector = new Entity(scrutatorAnalyzer());
        $collector->setAppPaths(testAppPath());

        $post = $collector->collect()
            ->filter(fn(EntityComponent $entity): bool => $entity->name === Post::class)
            ->first();

        expect(array_keys($post->getAttributes()))->toContain('public_note');
        expect(array_keys($post->getAttributes()))->not->toContain('secret_note');
    });

    it('drops a marked entity', function (): void {
        $collector = new Entity(scrutatorAnalyzer());
        $collector->setAppPaths(testAppPath());

        $entities = $collector->collect();

        expect($entities->filter(fn(EntityComponent $entity): bool => $entity->name === SecretModel::class)->first())
            ->toBeNull();
    });

    it('drops a relation pointing at a marked entity', function (): void {
        $collector = new Entity(scrutatorAnalyzer());
        $collector->setAppPaths(testAppPath());

        $vault = $collector->collect()
            ->filter(fn(EntityComponent $entity): bool => $entity->name === Vault::class)
            ->first();

        expect($vault)->not->toBeNull();
        expect($vault->getRelations())->toBe([]);
    });
});

describe('reading a member by name', function (): void {
    it('falls back when the method a collector reads is marked', function (): void {
        $collector = new BroadcastEvent(scrutatorAnalyzer());
        $collector->setAppPaths(testAppPath());

        $event = $collector->collect()
            ->filter(fn(BroadcastEventComponent $event): bool => $event->className === MarkedBroadcastWithEvent::class)
            ->first();

        expect($event)->not->toBeNull();
        expect(array_keys($event->data->value))->toBe(['keptProperty']);
    });

    it('shares nothing when a marked share method is all there is', function (): void {
        $collector = new InertiaSharedData(scrutatorAnalyzer());
        $collector->setAppPaths(testAppPath());

        $shared = $collector->collect();

        expect($shared)->toHaveCount(3);
        expect($shared->filter(fn($data): bool => $data->data->value === [])->count())
            ->toBeGreaterThan(0);
    });
});

describe('broadcast events', function (): void {
    it('drops a marked event', function (): void {
        $collector = new BroadcastEvent(scrutatorAnalyzer());
        $collector->setAppPaths(testAppPath());

        $events = $collector->collect();
        $names = $events->map(fn(BroadcastEventComponent $event): string => $event->className)->toArray();

        expect($names)->not->toContain(IgnoredEvent::class);
    });
});

describe('conditional markers', function (): void {
    it('keeps a case while its callable condition passes', function (): void {
        Configure::write('features.fake_callable', true);

        $collector = new EnumCollector();
        $collector->setAppPaths(testAppPath());

        $enum = $collector->collect()
            ->filter(fn(Enum $enum): bool => $enum->name === ConditionalEnum::class)
            ->first();

        expect(array_keys($enum->cases))->toContain('CALLABLE_FAKE');
    });

    it('drops a case when its callable condition fails', function (): void {
        Configure::write('features.fake_callable', false);

        $collector = new EnumCollector();
        $collector->setAppPaths(testAppPath());

        $enum = $collector->collect()
            ->filter(fn(Enum $enum): bool => $enum->name === ConditionalEnum::class)
            ->first();

        expect(array_keys($enum->cases))->not->toContain('CALLABLE_FAKE');
    });
});
