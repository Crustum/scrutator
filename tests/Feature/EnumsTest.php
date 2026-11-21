<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Crustum\Scrutator\Collector\Enum as EnumCollector;
use Crustum\Scrutator\Component\Enum;
use TestApp\Enum\ConditionalEnum;
use TestApp\Enum\IgnoredEnum;
use TestApp\Enum\NumericEnum;
use TestApp\Enum\PartiallyIgnoredEnum;
use TestApp\Enum\Status;
use TestApp\Enum\UnitEnum;
use TestApp\Enum\UserRole;

beforeEach(function (): void {
    scrutatorResetState();

    $this->collector = new EnumCollector();
    $this->collector->setAppPaths(testAppPath());
});

describe('enum collection', function (): void {
    it('collects all enums from the application', function (): void {
        $enums = $this->collector->collect();

        expect($enums)->toHaveCount(7);
        expect($enums->map(fn(Enum $e): string => $e->name)->toArray())->toContain(Status::class, UserRole::class);
    });

    it('creates enum components with correct name', function (): void {
        $enums = $this->collector->collect();

        $status = $enums->filter(fn(Enum $e): bool => $e->name === Status::class)->first();
        $userRole = $enums->filter(fn(Enum $e): bool => $e->name === UserRole::class)->first();

        expect($status)->toBeInstanceOf(Enum::class);
        expect($userRole)->toBeInstanceOf(Enum::class);
    });

    it('captures all enum cases correctly', function (): void {
        $enums = $this->collector->collect();

        $status = $enums->filter(fn(Enum $e): bool => $e->name === Status::class)->first();

        expect($status->cases)->toHaveCount(7);
        expect($status->cases)->toMatchArray([
            'ACTIVE' => 'active',
            'INACTIVE' => 'inactive',
            'PENDING' => 'pending',
            'SUSPENDED' => 'suspended',
            'DRAFT' => 'draft',
            'PUBLISHED' => 'published',
            'ARCHIVED' => 'archived',
        ]);
    });

    it('captures user role enum cases correctly', function (): void {
        $enums = $this->collector->collect();

        $userRole = $enums->filter(fn(Enum $e): bool => $e->name === UserRole::class)->first();

        expect($userRole->cases)->toHaveCount(6);
        expect($userRole->cases)->toMatchArray([
            'ADMIN' => 'admin',
            'MODERATOR' => 'moderator',
            'USER' => 'user',
            'GUEST' => 'guest',
            'EDITOR' => 'editor',
            'VIEWER' => 'viewer',
        ]);
    });

    it('captures numeric enum cases correctly', function (): void {
        $enums = $this->collector->collect();

        $numeric = $enums->filter(fn(Enum $e): bool => $e->name === NumericEnum::class)->first();

        expect($numeric->cases)->toMatchArray([
            'ONE' => 1,
            'TWO' => 2,
        ]);
    });

    it('captures unit enum cases with positional values', function (): void {
        $enums = $this->collector->collect();

        $unit = $enums->filter(fn(Enum $e): bool => $e->name === UnitEnum::class)->first();

        expect($unit->cases)->toMatchArray([
            'BAR' => 0,
            'FOO' => 1,
        ]);
    });
});

describe('enum ignoring', function (): void {
    it('drops fully ignored enums', function (): void {
        $enums = $this->collector->collect();

        expect($enums->filter(fn(Enum $e): bool => $e->name === IgnoredEnum::class)->first())->toBeNull();
    });

    it('drops ignored cases but keeps the positions of the rest', function (): void {
        $enum = $this->collector->collect()
            ->filter(fn(Enum $e): bool => $e->name === PartiallyIgnoredEnum::class)->first();

        expect($enum->cases)->toBe([
            'PUBLIC_CASE' => 'public',
            'OTHER_CASE' => 'other',
        ]);
    });

    it('drops ignored cases without renumbering unit enum positions', function (): void {
        $enums = $this->collector->collect();

        expect($enums->filter(fn(Enum $e): bool => $e->name === ConditionalEnum::class)->first())->not->toBeNull();
    });
});

describe('enum file path', function (): void {
    it('sets file path on enum components', function (): void {
        $enums = $this->collector->collect();
        $status = $enums->filter(fn(Enum $e): bool => $e->name === Status::class)->first();

        expect($status->filePath())->toContain('Status.php');
    });
});

describe('enum lookup', function (): void {
    it('can get a specific enum by name', function (): void {
        $enum = $this->collector->get(Status::class);

        expect($enum)->not->toBeNull();
        expect($enum->name)->toBe(Status::class);
    });

    it('returns null for non-existent enums', function (): void {
        expect($this->collector->get('NonExistent\\Enum'))->toBeNull();
    });
});

describe('enums outside the scanned paths', function (): void {
    it('gets an enum outside the configured application paths', function (string $enum, array $cases): void {
        $this->collector->setAppPaths(testAppPath('Model/Entity'));
        expect($this->collector->collect())->toBeEmpty();

        $component = $this->collector->get($enum);

        expect($component->name)->toBe($enum);
        expect($component->cases)->toBe($cases);
        expect(realpath($component->filePath()))->toBe(
            realpath(testAppPath('Enum/' . substr($enum, strrpos($enum, '\\') + 1) . '.php')),
        );
    })->with([
        'integer backed enum' => [NumericEnum::class, ['ONE' => 1, 'TWO' => 2]],
        'unit enum' => [UnitEnum::class, ['BAR' => 0, 'FOO' => 1]],
        'string backed enum with an ignored case' => [PartiallyIgnoredEnum::class, [
            'PUBLIC_CASE' => 'public',
            'OTHER_CASE' => 'other',
        ]],
    ]);

    it('does not get an ignored enum', function (): void {
        expect($this->collector->get(IgnoredEnum::class))->toBeNull();
    });

    it('resolves conditional ignore markers when getting an enum', function (array $config, array $cases): void {
        foreach ($config as $key => $value) {
            Configure::write($key, $value);
        }

        expect($this->collector->get(ConditionalEnum::class)->cases)->toBe($cases);
    })->with([
        'hidden cases' => [[
            'features.fake' => false,
            'features.fake_callable' => false,
            'features.hide_retired' => true,
        ], ['REAL' => 'real']],
        'visible cases' => [[
            'features.fake' => true,
            'features.fake_callable' => true,
            'features.hide_retired' => false,
        ], [
            'REAL' => 'real',
            'FAKE' => 'fake',
            'CALLABLE_FAKE' => 'callable-fake',
            'RETIRED' => 'retired',
        ]],
    ]);
});
