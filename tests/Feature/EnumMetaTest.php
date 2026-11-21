<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Crustum\Scrutator\Collector\Enum as EnumCollector;
use Crustum\Scrutator\Component\Enum;
use TestApp\Enum\MetaEnum;
use TestApp\Enum\PartiallyIgnoredEnum;
use TestApp\Enum\Status;
use TestApp\Support\MetaCalls;

beforeEach(function (): void {
    scrutatorResetState();
    MetaCalls::flush();

    $collector = new EnumCollector();
    $collector->setAppPaths(testAppPath());

    $this->meta = fn(string $enum): array => $collector->collect()
        ->filter(fn(Enum $component): bool => $component->name === $enum)->first()
        ->meta();

    $this->enums = $collector;
});

it('resolves a method for every case', function (): void {
    expect(($this->meta)(MetaEnum::class))->toHaveKeys(['FIRST', 'SECOND']);

    expect(($this->meta)(MetaEnum::class)['FIRST']['label'])->toBe('The First');
    expect(($this->meta)(MetaEnum::class)['SECOND']['label'])->toBe('The Second');
    expect(($this->meta)(MetaEnum::class)['FIRST']['color'])->toBe('green');
});

it('normalizes values it can represent', function (): void {
    $meta = ($this->meta)(MetaEnum::class)['FIRST'];

    expect($meta['next'])->toBe('second');
    expect($meta['summary'])->toBe(['total' => 100, 'currency' => 'usd']);
    expect($meta['tags'])->toBe(['one', ['nested' => true]]);
});

it('leaves out a method that throws for one case alone', function (): void {
    $meta = ($this->meta)(MetaEnum::class);

    expect($meta['FIRST']['onlyForFirst'])->toBe('first only');
    expect($meta['SECOND'])->not->toHaveKey('onlyForFirst');
});

it('leaves out a value it cannot represent', function (): void {
    expect(($this->meta)(MetaEnum::class)['FIRST'])->not->toHaveKey('unrepresentable');
});

it('leaves out methods it cannot call for every case', function (): void {
    expect(($this->meta)(MetaEnum::class)['FIRST'])
        ->not->toHaveKey('withArgument')
        ->not->toHaveKey('generated')
        ->not->toHaveKey('nothing')
        ->not->toHaveKey('statically');
});

it('leaves out a marked method', function (): void {
    expect(($this->meta)(MetaEnum::class)['FIRST'])->not->toHaveKey('internalNote');
});

it('leaves out a conditionally marked method while its condition fails', function (): void {
    expect(($this->meta)(MetaEnum::class)['FIRST'])->not->toHaveKey('flagged');
});

it('keeps a conditionally marked method while its condition holds', function (): void {
    Configure::write('features.fake', true);

    expect(($this->meta)(MetaEnum::class)['FIRST']['flagged'])->toBe('flagged');
});

it('includes a method provided by a trait', function (): void {
    expect(($this->meta)(MetaEnum::class)['FIRST']['topic'])->toBe('topic-first');
});

it('is empty for an enum without methods', function (): void {
    expect(($this->meta)(Status::class))->toBe([]);
});

it('never calls a method on a marked case', function (): void {
    $meta = ($this->meta)(PartiallyIgnoredEnum::class);

    expect(array_keys($meta))->toBe(['PUBLIC_CASE', 'OTHER_CASE']);
    expect(MetaCalls::$cases)->toBe(['PUBLIC_CASE', 'OTHER_CASE']);
});

it('resolves once per component', function (): void {
    $component = $this->enums->collect()
        ->filter(fn(Enum $enum): bool => $enum->name === PartiallyIgnoredEnum::class)->first();

    $component->meta();
    $component->meta();

    expect(MetaCalls::$cases)->toBe(['PUBLIC_CASE', 'OTHER_CASE']);
});

it('does not resolve while collecting', function (): void {
    $this->enums->collect();

    expect(MetaCalls::$cases)->toBe([]);
});
