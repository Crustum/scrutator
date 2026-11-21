<?php
declare(strict_types=1);

use Crustum\Broadcasting\Broadcaster\LogBroadcaster;
use Crustum\Scrutator\Collector\BroadcastChannel;
use Crustum\Scrutator\Component\BroadcastChannel as BroadcastChannelComponent;
use TestApp\Model\Entity\SecretModel;

beforeEach(function (): void {
    scrutatorResetState();

    $broadcaster = new LogBroadcaster();
    $broadcaster->registerChannel('users.{id}', fn($user, $id): bool => (int)$user->id === (int)$id);
    $broadcaster->registerChannel('posts', fn(): bool => true);

    $this->collector = new BroadcastChannel($broadcaster);
});

describe('broadcast channel collection', function (): void {
    it('collects broadcast channels from the application', function (): void {
        $channels = $this->collector->collect();

        expect($channels)->not->toBeEmpty();
    });

    it('creates BroadcastChannel components', function (): void {
        $channels = $this->collector->collect();

        $channels->each(function ($channel): void {
            expect($channel)->toBeInstanceOf(BroadcastChannelComponent::class);
        });
    });

    it('captures channel names', function (): void {
        $channels = $this->collector->collect();

        $names = $channels->map(fn(BroadcastChannelComponent $c): string => $c->name)->toArray();

        expect($names)->toContain('users.{id}');
        expect($names)->toContain('posts');
    });

    it('captures channel resolver', function (): void {
        $channels = $this->collector->collect();
        $usersChannel = $channels->filter(fn(BroadcastChannelComponent $c): bool => $c->name === 'users.{id}')->first();

        expect($usersChannel->resolvesTo)->not->toBeNull();
    });

    it('drops channels pointing at a marked class', function (): void {
        $broadcaster = new LogBroadcaster();
        $broadcaster->registerChannel('posts', fn(): bool => true);
        $broadcaster->registerChannel('secrets', SecretModel::class);

        $channels = (new BroadcastChannel($broadcaster))->collect();

        expect($channels->filter(fn(BroadcastChannelComponent $c): bool => $c->name === 'secrets')->first())->toBeNull();
        expect($channels->filter(fn(BroadcastChannelComponent $c): bool => $c->name === 'posts')->first())->not->toBeNull();
    });
});
