<?php
declare(strict_types=1);

use Crustum\Scrutator\Collector\BroadcastEvent;
use Crustum\Scrutator\Component\BroadcastEvent as BroadcastEventComponent;
use TestApp\Event\IgnoredEvent;
use TestApp\Event\PostCreated;
use TestApp\Event\PostUpdated;
use TestApp\Event\UserCreated;
use TestApp\Event\UserUpdated;

beforeEach(function (): void {
    scrutatorResetState();

    $this->collector = new BroadcastEvent(scrutatorAnalyzer());
    $this->collector->setAppPaths(testAppPath());
});

describe('broadcast event collection', function (): void {
    it('collects broadcast events from the application', function (): void {
        $events = $this->collector->collect();

        expect($events)->not->toBeEmpty();
    });

    it('drops the marked event', function (): void {
        $events = $this->collector->collect();

        expect($events->filter(fn(BroadcastEventComponent $e): bool => $e->className === IgnoredEvent::class)->first())
            ->toBeNull();
    });

    it('finds UserCreated event', function (): void {
        $events = $this->collector->collect();
        $userCreated = $events->filter(fn(BroadcastEventComponent $e): bool => $e->className === UserCreated::class)->first();

        expect($userCreated)->not->toBeNull();
        expect($userCreated)->toBeInstanceOf(BroadcastEventComponent::class);
    });

    it('finds PostUpdated event', function (): void {
        $events = $this->collector->collect();
        $postUpdated = $events->filter(fn(BroadcastEventComponent $e): bool => $e->className === PostUpdated::class)->first();

        expect($postUpdated)->not->toBeNull();
        expect($postUpdated)->toBeInstanceOf(BroadcastEventComponent::class);
    });

    it('finds PostCreated event', function (): void {
        $events = $this->collector->collect();

        expect($events->filter(fn(BroadcastEventComponent $e): bool => $e->className === PostCreated::class)->first())
            ->not->toBeNull();
    });

    it('finds UserUpdated event', function (): void {
        $events = $this->collector->collect();

        expect($events->filter(fn(BroadcastEventComponent $e): bool => $e->className === UserUpdated::class)->first())
            ->not->toBeNull();
    });

    it('caches collection results', function (): void {
        $firstCall = $this->collector->getCollection();
        $secondCall = $this->collector->getCollection();

        expect($firstCall)->toBe($secondCall);
    });
});

describe('broadcast event payloads', function (): void {
    it('reads the payload from analyzed broadcastData()', function (): void {
        $events = $this->collector->collect();
        $userCreated = $events->filter(fn(BroadcastEventComponent $e): bool => $e->className === UserCreated::class)->first();

        expect(array_keys($userCreated->data->value))->toContain('user');
    });

    it('sets file path on event components', function (): void {
        $events = $this->collector->collect();
        $userCreated = $events->filter(fn(BroadcastEventComponent $e): bool => $e->className === UserCreated::class)->first();

        expect($userCreated->filePath())->toContain('UserCreated.php');
    });
});
