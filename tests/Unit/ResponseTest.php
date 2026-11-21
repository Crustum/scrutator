<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzer\ArrayableResolver;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Scrutator\Collector\Response;
use Crustum\Scrutator\Component\ResourceResponse;
use TestApp\Http\Resource\UserResource;

function resourceResponseCollector(): Response
{
    $analyzer = scrutatorAnalyzer();

    return new class ($analyzer, new ArrayableResolver($analyzer)) extends Response {
        /**
         * @param \Crustum\Investigator\Analyzed\MethodResult $result Analyzed method
         * @return list<\Crustum\Scrutator\Component\ResourceResponse>
         */
        public function getResourceResponse(MethodResult $result): array
        {
            return parent::getResourceResponse($result);
        }
    };
}

it('maps a resource class to a single resource component', function (): void {
    $result = new MethodResult('show');
    $result->addReturnType(new ClassType(UserResource::class), 1);

    $responses = resourceResponseCollector()->getResourceResponse($result);

    expect($responses)->toHaveCount(1);
    expect($responses[0])->toBeInstanceOf(ResourceResponse::class);
    expect($responses[0]->resourceClass)->toBe(UserResource::class);
    expect($responses[0]->isCollection)->toBeFalse();
    expect($responses[0]->wrap)->toBe('data');
    expect(array_keys($responses[0]->data))->toEqual(['id', 'name', 'email']);
});

it('maps an array of resources to a collection component', function (): void {
    $result = new MethodResult('index');
    $result->addReturnType(new ArrayType([new ClassType(UserResource::class)]), 1);

    $responses = resourceResponseCollector()->getResourceResponse($result);

    expect($responses)->toHaveCount(1);
    expect($responses[0])->toBeInstanceOf(ResourceResponse::class);
    expect($responses[0]->resourceClass)->toBe(UserResource::class);
    expect($responses[0]->isCollection)->toBeTrue();
    expect($responses[0]->wrap)->toBeNull();
});
