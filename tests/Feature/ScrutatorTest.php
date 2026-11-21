<?php
declare(strict_types=1);

use Cake\Collection\CollectionInterface;
use Crustum\Broadcasting\Broadcasting;
use Crustum\Scrutator\Component\BroadcastChannel;
use Crustum\Scrutator\Component\BroadcastEvent;
use Crustum\Scrutator\Component\Entity;
use Crustum\Scrutator\Component\Enum;
use Crustum\Scrutator\Component\Route;
use Crustum\Scrutator\Scrutator;

beforeEach(function (): void {
    scrutatorResetState();

    Broadcasting::setConfig('default', ['className' => 'Crustum/Broadcasting.Log']);
    Broadcasting::channel('test.channel', fn(): bool => true);

    $this->scrutator = scrutatorContainer()->get(Scrutator::class);
    $this->scrutator->setBasePaths(testAppPath())->setAppPaths(testAppPath());
});

afterEach(function (): void {
    Broadcasting::drop('default');

    scrutatorResetState();
});

describe('route callbacks', function (): void {
    it('registers onRoute callback', function (): void {
        $called = false;
        $receivedRoute = null;

        $this->scrutator->onRoute(function (Route $route) use (&$called, &$receivedRoute): void {
            $called = true;
            $receivedRoute = $route;
        });

        $this->scrutator->walk();

        expect($called)->toBeTrue();
        expect($receivedRoute)->toBeInstanceOf(Route::class);
    });

    it('calls onRoute callback for each route', function (): void {
        $routes = [];

        $this->scrutator->onRoute(function (Route $route) use (&$routes): void {
            $routes[] = $route;
        });

        $this->scrutator->walk();

        expect($routes)->not->toBeEmpty();
    });

    it('registers onRoutes collection callback', function (): void {
        $receivedCollection = null;

        $this->scrutator->onRoutes(function (CollectionInterface $routes) use (&$receivedCollection): void {
            $receivedCollection = $routes;
        });

        $this->scrutator->walk();

        expect($receivedCollection)->toBeInstanceOf(CollectionInterface::class);
        expect($receivedCollection)->not->toBeEmpty();
    });
});

describe('entity callbacks', function (): void {
    it('registers onEntity callback', function (): void {
        $called = false;
        $receivedEntity = null;

        $this->scrutator->onEntity(function (Entity $entity) use (&$called, &$receivedEntity): void {
            $called = true;
            $receivedEntity = $entity;
        });

        $this->scrutator->walk();

        expect($called)->toBeTrue();
        expect($receivedEntity)->toBeInstanceOf(Entity::class);
    });

    it('calls onEntity callback for each entity', function (): void {
        $entities = [];

        $this->scrutator->onEntity(function (Entity $entity) use (&$entities): void {
            $entities[] = $entity;
        });

        $this->scrutator->walk();

        expect($entities)->not->toBeEmpty();
    });

    it('registers onEntities collection callback', function (): void {
        $receivedCollection = null;

        $this->scrutator->onEntities(function (CollectionInterface $entities) use (&$receivedCollection): void {
            $receivedCollection = $entities;
        });

        $this->scrutator->walk();

        expect($receivedCollection)->toBeInstanceOf(CollectionInterface::class);
        expect($receivedCollection)->not->toBeEmpty();
    });
});

describe('enum callbacks', function (): void {
    it('registers onEnum callback', function (): void {
        $called = false;
        $receivedEnum = null;

        $this->scrutator->onEnum(function (Enum $enum) use (&$called, &$receivedEnum): void {
            $called = true;
            $receivedEnum = $enum;
        });

        $this->scrutator->walk();

        expect($called)->toBeTrue();
        expect($receivedEnum)->toBeInstanceOf(Enum::class);
    });

    it('calls onEnum callback for each enum', function (): void {
        $enums = [];

        $this->scrutator->onEnum(function (Enum $enum) use (&$enums): void {
            $enums[] = $enum;
        });

        $this->scrutator->walk();

        expect($enums)->toHaveCount(7);
    });

    it('registers onEnums collection callback', function (): void {
        $receivedCollection = null;

        $this->scrutator->onEnums(function (CollectionInterface $enums) use (&$receivedCollection): void {
            $receivedCollection = $enums;
        });

        $this->scrutator->walk();

        expect($receivedCollection)->toBeInstanceOf(CollectionInterface::class);
        expect($receivedCollection)->toHaveCount(7);
    });
});

describe('broadcast event callbacks', function (): void {
    it('registers onBroadcastEvent callback', function (): void {
        $called = false;
        $receivedEvent = null;

        $this->scrutator->onBroadcastEvent(function (BroadcastEvent $event) use (&$called, &$receivedEvent): void {
            $called = true;
            $receivedEvent = $event;
        });

        $this->scrutator->walk();

        expect($called)->toBeTrue();
        expect($receivedEvent)->toBeInstanceOf(BroadcastEvent::class);
    });

    it('registers onBroadcastEvents collection callback', function (): void {
        $receivedCollection = null;

        $this->scrutator->onBroadcastEvents(function (CollectionInterface $events) use (&$receivedCollection): void {
            $receivedCollection = $events;
        });

        $this->scrutator->walk();

        expect($receivedCollection)->toBeInstanceOf(CollectionInterface::class);
        expect($receivedCollection)->not->toBeEmpty();
    });
});

describe('broadcast channel callbacks', function (): void {
    it('registers onBroadcastChannel callback', function (): void {
        $called = false;
        $receivedChannel = null;

        $this->scrutator->onBroadcastChannel(function (BroadcastChannel $channel) use (&$called, &$receivedChannel): void {
            $called = true;
            $receivedChannel = $channel;
        });

        $this->scrutator->walk();

        expect($called)->toBeTrue();
        expect($receivedChannel)->toBeInstanceOf(BroadcastChannel::class);
    });

    it('registers onBroadcastChannels collection callback', function (): void {
        $receivedCollection = null;

        $this->scrutator->onBroadcastChannels(function (CollectionInterface $channels) use (&$receivedCollection): void {
            $receivedCollection = $channels;
        });

        $this->scrutator->walk();

        expect($receivedCollection)->toBeInstanceOf(CollectionInterface::class);
        expect($receivedCollection)->not->toBeEmpty();
    });
});

describe('environment variable callbacks', function (): void {
    it('registers onEnvironmentVariables collection callback', function (): void {
        $receivedCollection = null;

        $this->scrutator->onEnvironmentVariables(function (CollectionInterface $variables) use (&$receivedCollection): void {
            $receivedCollection = $variables;
        });

        $this->scrutator->walk();

        expect($receivedCollection)->toBeInstanceOf(CollectionInterface::class);
    });
});

describe('multiple callbacks', function (): void {
    it('supports multiple callbacks for the same type', function (): void {
        $callCount = 0;

        $this->scrutator->onEnum(function () use (&$callCount): void {
            $callCount++;
        });

        $this->scrutator->onEnum(function () use (&$callCount): void {
            $callCount++;
        });

        $this->scrutator->walk();

        expect($callCount)->toBe(14);
    });

    it('supports callbacks for different types', function (): void {
        $enumCount = 0;
        $entityCount = 0;
        $routeCount = 0;

        $this->scrutator->onEnum(function () use (&$enumCount): void {
            $enumCount++;
        });

        $this->scrutator->onEntity(function () use (&$entityCount): void {
            $entityCount++;
        });

        $this->scrutator->onRoute(function () use (&$routeCount): void {
            $routeCount++;
        });

        $this->scrutator->walk();

        expect($enumCount)->toBeGreaterThan(0);
        expect($entityCount)->toBeGreaterThan(0);
        expect($routeCount)->toBeGreaterThan(0);
    });
});
