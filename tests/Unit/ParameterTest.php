<?php
declare(strict_types=1);

use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;
use Crustum\Scrutator\Support\RouteParameter;
use TestApp\Model\Entity\DocBlockBinding;
use TestApp\Model\Entity\User;

describe('RouteParameter', function (): void {
    it('can be instantiated with basic properties', function (): void {
        $param = new RouteParameter('user', false, null, null);

        expect($param->name)->toBe('user');
        expect($param->optional)->toBeFalse();
        expect($param->key)->toBeNull();
        expect($param->default)->toBeNull();
    });

    it('generates placeholder for required parameters', function (): void {
        $param = new RouteParameter('user', false, null, null);

        expect($param->placeholder)->toBe('{user}');
    });

    it('generates placeholder for optional parameters', function (): void {
        $param = new RouteParameter('user', true, null, null);

        expect($param->placeholder)->toBe('{user?}');
    });

    it('stores the binding key', function (): void {
        $param = new RouteParameter('user', false, 'uuid', null);

        expect($param->key)->toBe('uuid');
    });

    it('stores the default value', function (): void {
        $param = new RouteParameter('locale', true, null, 'en');

        expect($param->default)->toBe('en');
    });

    it('has default types when no bound parameter', function (): void {
        $param = new RouteParameter('id', false, null, null);

        expect($param->types)->toEqual([Type::string(), Type::number()]);
    });

    it('resolves bound model parameter type from the database schema', function (): void {
        $reflection = new ReflectionFunction(fn(User $user): null => null);
        $bound = $reflection->getParameters()[0];

        $param = new RouteParameter('user', false, null, null, $bound);

        expect($param->types)->toHaveCount(1);
        expect($param->types[0])->toBeInstanceOf(IntType::class);
        expect($param->key)->toBe('id');
    });

    it('falls back to model docblock @property tags when the schema is unavailable', function (): void {
        // DocBlockBinding points at a table that does not exist, so the
        // schema cannot describe it and only the @property docblock remains.
        $reflection = new ReflectionFunction(fn(DocBlockBinding $binding): null => null);
        $bound = $reflection->getParameters()[0];

        $param = new RouteParameter('binding', false, null, null, $bound);

        expect($param->types)->toHaveCount(1);
        expect($param->types[0])->toBeInstanceOf(IntType::class);
        expect($param->key)->toBe('id');
    });

    it('resolves an explicit string key via the model docblock', function (): void {
        $reflection = new ReflectionFunction(fn(DocBlockBinding $binding): null => null);
        $bound = $reflection->getParameters()[0];

        $param = new RouteParameter('binding', false, 'slug', null, $bound);

        expect($param->types)->toHaveCount(1);
        expect($param->types[0])->toBeInstanceOf(StringType::class);
        expect($param->key)->toBe('slug');
    });
});
