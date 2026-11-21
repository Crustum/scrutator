<?php
declare(strict_types=1);

use Crustum\Scrutator\Collector\InertiaSharedData;
use Crustum\Scrutator\Component\InertiaSharedData as InertiaSharedDataComponent;

beforeEach(function (): void {
    scrutatorResetState();

    $this->collector = new InertiaSharedData(scrutatorAnalyzer());
    $this->collector->setAppPaths(testAppPath());
});

it('collects all inertia middleware classes', function (): void {
    $sharedData = $this->collector->collect();

    expect($sharedData)->toHaveCount(3);
});

it('creates shared data components with correct structure', function (): void {
    $sharedData = $this->collector->collect();

    expect($sharedData->first())->toBeInstanceOf(InertiaSharedDataComponent::class);
});

it('sets withAllErrors to false when property is not overridden', function (): void {
    $sharedData = $this->collector->collect();

    $component = $sharedData->filter(
        fn(InertiaSharedDataComponent $c): bool => $c->withAllErrors === false,
    )->first();

    expect($component)->toBeInstanceOf(InertiaSharedDataComponent::class);
});

it('sets withAllErrors to true when property is set to true', function (): void {
    $sharedData = $this->collector->collect();

    $component = $sharedData->filter(
        fn(InertiaSharedDataComponent $c): bool => $c->withAllErrors,
    )->first();

    expect($component)->toBeInstanceOf(InertiaSharedDataComponent::class);
});

it('shares an empty shape when the share method is marked', function (): void {
    $sharedData = $this->collector->collect();

    $empty = $sharedData->filter(
        fn(InertiaSharedDataComponent $c): bool => $c->data->value === [],
    );

    expect($empty->count())->toBeGreaterThan(0);
});
