<?php
declare(strict_types=1);

use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\StringType;
use Crustum\Scrutator\Component\BroadcastChannel;
use Crustum\Scrutator\Component\BroadcastEvent;
use Crustum\Scrutator\Component\Entity;
use Crustum\Scrutator\Component\Enum;
use Crustum\Scrutator\Component\EnvironmentVariable;
use Crustum\Scrutator\Component\InertiaResponse;
use Crustum\Scrutator\Component\InertiaSharedData;
use Crustum\Scrutator\Component\JsonApiResponse;
use Crustum\Scrutator\Component\JsonResponse;
use Crustum\Scrutator\Component\ResourceResponse;
use Crustum\Scrutator\Component\Validator;
use Crustum\Scrutator\Support\Verb;
use Crustum\Scrutator\Validation\Rule;
use TestApp\Enum\Status;
use TestApp\Event\UserCreated;
use TestApp\Http\Resource\UserJsonApiResource;
use TestApp\Http\Resource\UserResource;
use TestApp\Model\Entity\User;

describe('Enum component', function (): void {
    it('can be instantiated with name and cases', function (): void {
        $enum = new Enum(Status::class, [
            'ACTIVE' => 'active',
            'INACTIVE' => 'inactive',
        ]);

        expect($enum->name)->toBe(Status::class);
        expect($enum->cases)->toBe([
            'ACTIVE' => 'active',
            'INACTIVE' => 'inactive',
        ]);
    });

    it('supports HasFilePathTrait trait', function (): void {
        $enum = new Enum(Status::class, ['ACTIVE' => 'active']);
        $enum->setFilePath('/path/to/Status.php');

        expect($enum->filePath())->toBe('/path/to/Status.php');
    });
});

describe('Entity component', function (): void {
    it('can be instantiated with name', function (): void {
        $entity = new Entity(User::class);

        expect($entity->name)->toBe(User::class);
    });

    it('can add and retrieve attributes', function (): void {
        $entity = new Entity(User::class);
        $type = new StringType();

        $entity->addAttribute('name', $type);
        $entity->addAttribute('email', $type);

        $attributes = $entity->getAttributes();

        expect($attributes)->toHaveKey('name');
        expect($attributes)->toHaveKey('email');
    });

    it('can add and retrieve relations', function (): void {
        $entity = new Entity(User::class);
        $type = new StringType();

        $entity->addRelation('posts', $type);
        $entity->addRelation('profile', $type);

        $relations = $entity->getRelations();

        expect($relations)->toHaveKey('posts');
        expect($relations)->toHaveKey('profile');
    });

    it('filters hidden attributes out of visibleProperties()', function (): void {
        $entity = new Entity(User::class);
        $entity->addAttribute('email', new StringType());
        $entity->addAttribute('password', new StringType());
        $entity->setHidden(['password']);

        $visible = $entity->visibleProperties();

        expect($visible)->toHaveKey('email');
        expect($visible)->not->toHaveKey('password');
    });
});

describe('BroadcastChannel component', function (): void {
    it('can be instantiated with name and resolver', function (): void {
        $callback = fn(): true => true;
        $channel = new BroadcastChannel('users.{id}', $callback);

        expect($channel->name)->toBe('users.{id}');
        expect($channel->resolvesTo)->toBe($callback);
    });
});

describe('BroadcastEvent component', function (): void {
    it('can be instantiated with name, className, and data', function (): void {
        $data = new ArrayType(['user' => new StringType()]);
        $event = new BroadcastEvent('user.created', UserCreated::class, $data);

        expect($event->name)->toBe('user.created');
        expect($event->className)->toBe(UserCreated::class);
        expect($event->data)->toBe($data);
    });

    it('supports HasFilePathTrait trait', function (): void {
        $data = new ArrayType([]);
        $event = new BroadcastEvent('user.created', UserCreated::class, $data);
        $event->setFilePath('/path/to/UserCreated.php');

        expect($event->filePath())->toBe('/path/to/UserCreated.php');
    });
});

describe('EnvironmentVariable component', function (): void {
    it('can be instantiated with key and string value', function (): void {
        $env = new EnvironmentVariable('APP_NAME', 'Scrutator');

        expect($env->key)->toBe('APP_NAME');
        expect($env->value)->toBe('Scrutator');
    });

    it('can hold integer values', function (): void {
        $env = new EnvironmentVariable('CACHE_TTL', 3600);

        expect($env->key)->toBe('CACHE_TTL');
        expect($env->value)->toBe(3600);
    });

    it('can hold boolean values', function (): void {
        $env = new EnvironmentVariable('APP_DEBUG', true);

        expect($env->key)->toBe('APP_DEBUG');
        expect($env->value)->toBeTrue();
    });

    it('can hold null values', function (): void {
        $env = new EnvironmentVariable('OPTIONAL_KEY', null);

        expect($env->key)->toBe('OPTIONAL_KEY');
        expect($env->value)->toBeNull();
    });
});

describe('InertiaResponse component', function (): void {
    it('can be instantiated with component and data', function (): void {
        $response = new InertiaResponse('Pages/Dashboard', [
            'user' => new StringType(),
        ]);

        expect($response->component)->toBe('Pages/Dashboard');
        expect($response->data)->toHaveKey('user');
    });
});

describe('InertiaSharedData component', function (): void {
    it('can be instantiated with data', function (): void {
        $data = new ArrayType(['auth' => new StringType()]);
        $shared = new InertiaSharedData($data);

        expect($shared->data)->toBe($data);
    });
});

describe('JsonResponse component', function (): void {
    it('can be instantiated with data array', function (): void {
        $data = ['status' => 'success', 'message' => 'Created'];
        $response = new JsonResponse($data);

        expect($response->data)->toBe($data);
    });
});

describe('ResourceResponse component', function (): void {
    it('can be instantiated with full attributes', function (): void {
        $data = ['id' => new StringType(), 'name' => new StringType()];
        $additional = ['version' => new StringType()];

        $response = new ResourceResponse(
            resourceClass: UserResource::class,
            data: $data,
            isCollection: false,
            wrap: 'data',
            additional: $additional,
        );

        expect($response->resourceClass)->toBe(UserResource::class);
        expect($response->data)->toBe($data);
        expect($response->isCollection)->toBeFalse();
        expect($response->wrap)->toBe('data');
        expect($response->additional)->toBe($additional);
    });

    it('supports collection and null wrap', function (): void {
        $response = new ResourceResponse(
            resourceClass: UserResource::class,
            data: ['id' => new StringType()],
            isCollection: true,
            wrap: null,
        );

        expect($response->isCollection)->toBeTrue();
        expect($response->wrap)->toBeNull();
        expect($response->additional)->toBe([]);
    });
});

describe('JsonApiResponse component', function (): void {
    it('can be instantiated with all sections', function (): void {
        $attributes = ['name' => new StringType()];
        $relationships = ['posts' => new StringType()];
        $links = ['self' => new StringType()];
        $meta = ['count' => new StringType()];
        $additional = ['version' => new StringType()];

        $response = new JsonApiResponse(
            resourceClass: UserJsonApiResource::class,
            attributes: $attributes,
            relationships: $relationships,
            links: $links,
            meta: $meta,
            isCollection: false,
            additional: $additional,
        );

        expect($response->resourceClass)->toBe(UserJsonApiResource::class);
        expect($response->attributes)->toBe($attributes);
        expect($response->relationships)->toBe($relationships);
        expect($response->links)->toBe($links);
        expect($response->meta)->toBe($meta);
        expect($response->isCollection)->toBeFalse();
        expect($response->additional)->toBe($additional);
    });

    it('supports collection responses', function (): void {
        $response = new JsonApiResponse(
            resourceClass: UserJsonApiResource::class,
            attributes: ['name' => new StringType()],
            relationships: [],
            links: [],
            meta: [],
            isCollection: true,
        );

        expect($response->isCollection)->toBeTrue();
        expect($response->additional)->toBe([]);
    });
});

describe('Validator component', function (): void {
    it('can be instantiated with rules', function (): void {
        $rules = [
            'name' => [new Rule(['required', []])],
            'email' => [new Rule(['required', []])],
        ];
        $validator = new Validator($rules);

        expect($validator->rules)->toBe($rules);
    });
});

describe('Verb component', function (): void {
    it('normalizes verb to lowercase', function (): void {
        $verb = new Verb('GET');

        expect($verb->actual)->toBe('get');
    });

    it('sets formSafe to get for GET requests', function (): void {
        $verb = new Verb('GET');

        expect($verb->formSafe)->toBe('get');
    });

    it('sets formSafe to get for HEAD requests', function (): void {
        $verb = new Verb('HEAD');

        expect($verb->formSafe)->toBe('get');
    });

    it('sets formSafe to get for OPTIONS requests', function (): void {
        $verb = new Verb('OPTIONS');

        expect($verb->formSafe)->toBe('get');
    });

    it('sets formSafe to post for POST requests', function (): void {
        $verb = new Verb('POST');

        expect($verb->formSafe)->toBe('post');
    });

    it('sets formSafe to post for PUT requests', function (): void {
        $verb = new Verb('PUT');

        expect($verb->formSafe)->toBe('post');
    });

    it('sets formSafe to post for PATCH requests', function (): void {
        $verb = new Verb('PATCH');

        expect($verb->formSafe)->toBe('post');
    });

    it('sets formSafe to post for DELETE requests', function (): void {
        $verb = new Verb('DELETE');

        expect($verb->formSafe)->toBe('post');
    });
});
