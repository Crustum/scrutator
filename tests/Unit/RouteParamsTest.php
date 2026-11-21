<?php
declare(strict_types=1);

use Cake\Routing\Route\Route as CakeRoute;
use Crustum\Scrutator\Component\InertiaResponse;
use Crustum\Scrutator\Component\Route as RouteComponent;
use Crustum\Scrutator\Support\RouteParameter;

describe('Route parameter and inertia flag', function (): void {
    it('exposes nullable and key info', function (): void {
        $param = new RouteParameter('id', false, 'id', null);
        expect($param->name)->toBe('id');
        expect($param->placeholder)->toBe('{id}');
        expect($param->nullable)->toBeFalse();

        $optional = new RouteParameter('filter', true, null, null);
        expect($optional->placeholder)->toBe('{filter?}');
        expect($optional->nullable)->toBeTrue();
    });

    it('flags inertia responses', function (): void {
        $route = new CakeRoute('/pages', ['controller' => 'Pages', 'action' => 'display']);
        $component = new RouteComponent($route, [], null, null);
        expect($component->hasInertiaResponses())->toBeFalse();
        $component->setPossibleResponses([new InertiaResponse('Home', [])]);
        expect($component->hasInertiaResponses())->toBeTrue();
    });
});
