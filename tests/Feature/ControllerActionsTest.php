<?php
declare(strict_types=1);

use Crustum\Scrutator\Collector\ControllerAction;
use Crustum\Scrutator\Component\ControllerAction as ControllerActionComponent;
use TestApp\Controller\ActionVerbsController;
use TestApp\Controller\Admin\ReportsController;
use TestApp\Controller\TraitActionController;
use TestApp\FakePlugin\Controller\WidgetController;

beforeEach(function (): void {
    scrutatorResetState();

    $this->collector = new ControllerAction(scrutatorAnalyzer(), scrutatorReflector());
    $this->collector->setAppPaths(testAppPath());
});

describe('controller action collection', function (): void {
    it('collects actions from Cake controllers', function (): void {
        $actions = $this->collector->collect();

        expect($actions)->not->toBeEmpty();
        expect($actions->filter(fn(ControllerActionComponent $a): bool => $a->class === ActionVerbsController::class)->count())->toBe(4);
    });

    it('skips base controller methods and non-actions', function (): void {
        $actions = $this->collector->collect()->filter(
            fn(ControllerActionComponent $a): bool => $a->class === ActionVerbsController::class,
        );

        $names = $actions->map(fn(ControllerActionComponent $a): string => $a->action)->toList();
        sort($names);

        expect($names)->toBe(['add', 'index', 'search', 'show']);
    });

    it('reads restrictive and additive verbs', function (): void {
        $actions = $this->collector->collect()->filter(
            fn(ControllerActionComponent $a): bool => $a->class === ActionVerbsController::class,
        )->combine(
            fn(ControllerActionComponent $a): string => $a->action,
            fn(ControllerActionComponent $a): array => $a->methods,
        )->toArray();

        expect($actions['index'])->toBe(['GET']);
        expect($actions['add'])->toBe(['POST', 'PUT']);
        expect($actions['search'])->toBe(['GET', 'POST']);
    });

    it('splits required and optional URL parameters', function (): void {
        $search = $this->collector->collect()->filter(
            fn(ControllerActionComponent $a): bool => $a->class === ActionVerbsController::class && $a->action === 'search',
        )->first();

        expect($search->params)->toBe(['term']);
        expect($search->optionalParams)->toBe(['page']);
    });

    it('leaves out class-typed and variadic parameters', function (): void {
        $show = $this->collector->collect()->filter(
            fn(ControllerActionComponent $a): bool => $a->class === ActionVerbsController::class && $a->action === 'show',
        )->first();

        expect($show->params)->toBe(['id']);
        expect($show->optionalParams)->toBe(['format']);
    });

    it('drops marked actions and marked controllers', function (): void {
        $actions = $this->collector->collect();

        expect($actions->filter(fn(ControllerActionComponent $a): bool => $a->class === ActionVerbsController::class && $a->action === 'hidden')->first())->toBeNull();
        expect($actions->filter(fn(ControllerActionComponent $a): bool => str_contains($a->class, 'MarkedController'))->first())->toBeNull();
    });

    it('derives the prefix from the controller sub-namespace', function (): void {
        $overview = $this->collector->collect()->filter(
            fn(ControllerActionComponent $a): bool => $a->class === ReportsController::class,
        )->first();

        expect($overview)->not->toBeNull();
        expect($overview->controller)->toBe('Reports');
        expect($overview->prefix)->toBe('Admin');
        expect($overview->plugin)->toBeNull();
    });

    it('derives the plugin from a plugin controller namespace', function (): void {
        $widget = $this->collector->collect()->filter(
            fn(ControllerActionComponent $a): bool => $a->class === WidgetController::class,
        )->first();

        expect($widget)->not->toBeNull();
        expect($widget->plugin)->toBe('TestApp/FakePlugin');
        expect($widget->prefix)->toBeNull();
    });

    it('carries file and line', function (): void {
        $index = $this->collector->collect()->filter(
            fn(ControllerActionComponent $a): bool => $a->class === ActionVerbsController::class && $a->action === 'index',
        )->first();

        expect($index->filePath())->toEndWith('ActionVerbsController.php');
        expect($index->line)->toBeGreaterThan(0);
    });

    it('reads verbs from trait-provided actions', function (): void {
        $actions = $this->collector->collect()->filter(
            fn(ControllerActionComponent $a): bool => $a->class === TraitActionController::class,
        )->combine(
            fn(ControllerActionComponent $a): string => $a->action,
            fn(ControllerActionComponent $a): array => $a->methods,
        )->toArray();

        expect($actions['index'])->toBe(['GET']);
        expect($actions['verify'])->toBe(['GET', 'POST']);
    });
});
