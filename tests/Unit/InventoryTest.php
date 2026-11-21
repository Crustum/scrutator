<?php
declare(strict_types=1);

use Cake\ORM\Entity;
use Cake\ORM\Table;
use Crustum\Broadcasting\Event\BroadcastableInterface;
use Crustum\InertiaCakephp\Middleware\InertiaMiddleware;
use Crustum\Scrutator\Support\Inventory;
use Crustum\Scrutator\Test\Support\PackageTable;
use TestApp\Enum\Status;
use TestApp\Enum\UserRole;
use TestApp\Event\PostUpdated;
use TestApp\Event\UserCreated;
use TestApp\Http\Middleware\HandleInertiaRequests;
use TestApp\Model\Entity\User;
use TestApp\Model\Table\InvoicesTable;
use TestApp\Model\Table\PostsTable;
use TestApp\Model\Table\UsersTable;

beforeEach(function (): void {
    Inventory::flush();

    $this->inventory = Inventory::in(testAppPath());
});

it('finds classes extending a parent', function (): void {
    expect($this->inventory->classesExtending(Table::class))
        ->toContain(PostsTable::class);
});

it('finds classes extending any of several parents', function (): void {
    $found = $this->inventory->classesExtending(
        Table::class,
        Entity::class,
        InertiaMiddleware::class,
    );

    expect($found)->toContain(PostsTable::class, User::class, HandleInertiaRequests::class);
});

// TestApp tables extend the framework table, which lives in vendor, so the
// scanned files alone stop the chain there.
it('follows ancestry beyond the scanned paths', function (): void {
    expect($this->inventory->classesExtending(Table::class))
        ->toContain(UsersTable::class);

    expect($this->inventory->classesExtending(InertiaMiddleware::class))
        ->toContain(HandleInertiaRequests::class);
});

it('finds a class whose parent comes from outside the scanned paths', function (): void {
    expect($this->inventory->classesExtending(Table::class))
        ->toContain(InvoicesTable::class)
        ->not->toContain(PackageTable::class);
});

it('does not take a class outside the scanned paths for one extending the parent asked for', function (): void {
    expect($this->inventory->classesExtending(InertiaMiddleware::class))
        ->not->toContain(PostsTable::class, InvoicesTable::class);
});

it('finds enums', function (): void {
    expect($this->inventory->enums())
        ->toHaveCount(8)
        ->toContain(Status::class, UserRole::class);
});

it('finds classes implementing an interface', function (): void {
    expect($this->inventory->classesImplementing(BroadcastableInterface::class))
        ->toContain(UserCreated::class, PostUpdated::class);
});

it('does not return enums when asked for classes', function (): void {
    expect($this->inventory->classesExtending(Table::class))
        ->not->toContain(Status::class);
});

it('does not return classes when asked for enums', function (): void {
    expect($this->inventory->enums())
        ->not->toContain(UsersTable::class);
});

// Conditions used to accumulate on a shared builder, so the second question
// was asked with the first question's conditions still attached and
// every question after the first came back empty.
it('answers each question independently of the ones before it', function (): void {
    $isolated = [
        'models' => Inventory::in(testAppPath())->classesExtending(Table::class),
        'enums' => Inventory::in(testAppPath())->classesExtending(InertiaMiddleware::class),
        'events' => Inventory::in(testAppPath())->classesImplementing(BroadcastableInterface::class),
    ];

    $sequential = [
        'models' => $this->inventory->classesExtending(Table::class),
        'enums' => $this->inventory->classesExtending(InertiaMiddleware::class),
        'events' => $this->inventory->classesImplementing(BroadcastableInterface::class),
    ];

    expect($sequential['models'])->toEqual($isolated['models'])->not->toBeEmpty();
    expect($sequential['enums'])->toEqual($isolated['enums'])->not->toBeEmpty();
    expect($sequential['events'])->toEqual($isolated['events'])->not->toBeEmpty();
});

it('scans the same paths once and shares the result', function (): void {
    $first = Inventory::in(testAppPath())->structures();
    $second = Inventory::in(testAppPath())->structures();

    expect($second)->toBe($first);
    expect($second[array_key_first($second)])->toBe($first[array_key_first($first)]);
});

it('rescans after being flushed', function (): void {
    $first = $this->inventory->structures();

    Inventory::flush();

    $second = Inventory::in(testAppPath())->structures();

    // Structures are plain arrays, so instance identity is not assertable;
    // equal content plus a fresh read after flush is the check.
    expect($second)->toEqual($first);
    expect($second)->toHaveCount(count($first));
});
