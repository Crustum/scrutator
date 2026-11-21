<?php
declare(strict_types=1);

use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Scrutator\Collector\Entity;
use Crustum\Scrutator\Component\Entity as EntityComponent;
use TestApp\Model\Entity\AttributeVisibility;
use TestApp\Model\Entity\AuditEntry;
use TestApp\Model\Entity\Comment;
use TestApp\Model\Entity\DocBlockBinding;
use TestApp\Model\Entity\Invoice;
use TestApp\Model\Entity\Post;
use TestApp\Model\Entity\SecretModel;
use TestApp\Model\Entity\User;
use TestApp\Model\Entity\Vault;
use TestApp\Model\Entity\Visibility;

beforeEach(function (): void {
    scrutatorResetState();

    $this->collector = new Entity(scrutatorAnalyzer());
    $this->collector->setAppPaths(testAppPath());
});

describe('entity collection', function (): void {
    it('collects entities from the application', function (): void {
        $entities = $this->collector->collect();

        expect($entities)->not->toBeEmpty();
    });

    it('finds the user entity', function (): void {
        $entities = $this->collector->collect();
        $user = $entities->filter(fn(EntityComponent $e): bool => $e->name === User::class)->first();

        expect($user)->not->toBeNull();
        expect($user)->toBeInstanceOf(EntityComponent::class);
    });

    it('finds an entity whose table base class comes from a package', function (): void {
        $entities = $this->collector->collect();

        expect($entities->filter(fn(EntityComponent $e): bool => $e->name === Invoice::class)->first())->not->toBeNull();
    });

    it('finds the post entity', function (): void {
        $entities = $this->collector->collect();
        $post = $entities->filter(fn(EntityComponent $e): bool => $e->name === Post::class)->first();

        expect($post)->not->toBeNull();
        expect($post)->toBeInstanceOf(EntityComponent::class);
    });
});

describe('entity attributes', function (): void {
    it('captures entity attributes', function (): void {
        $entities = $this->collector->collect();
        $user = $entities->filter(fn(EntityComponent $e): bool => $e->name === User::class)->first();

        $attributes = $user->getAttributes();

        expect($attributes)->not->toBeEmpty();
    });
});

describe('entity relations', function (): void {
    it('captures relations from entities', function (): void {
        $entities = $this->collector->collect();
        $user = $entities->filter(fn(EntityComponent $e): bool => $e->name === User::class)->first();

        $relations = $user->getRelations();

        expect($relations)->toBeArray();
    });

    it('captures belongsTo relations from the post entity', function (): void {
        $entities = $this->collector->collect();
        $post = $entities->filter(fn(EntityComponent $e): bool => $e->name === Post::class)->first();

        $relations = $post->getRelations();

        expect($relations)->toBeArray();
        expect($relations)->toHaveKey('user');
    });

    it('resolves belongsTo relation to a nullable related entity class', function (): void {
        $entities = $this->collector->collect();
        $post = $entities->filter(fn(EntityComponent $e): bool => $e->name === Post::class)->first();

        $relations = $post->getRelations();

        expect($relations)->toHaveKey('user');
        expect($relations['user'])->toBeInstanceOf(ClassType::class);
        expect($relations['user']->value)->toBe(User::class);
        expect($relations['user']->isNullable())->toBeTrue();
    });

    it('captures hasMany relation as an array of the related entity', function (): void {
        $entities = $this->collector->collect();
        $user = $entities->filter(fn(EntityComponent $e): bool => $e->name === User::class)->first();

        $relations = $user->getRelations();

        expect($relations)->toHaveKey('posts');
        expect($relations['posts'])->toBeInstanceOf(ArrayType::class);
        expect($relations['posts']->value[0])->toBeInstanceOf(ClassType::class);
        expect($relations['posts']->value[0]->value)->toBe(Post::class);
    });

    it('resolves hasOne relation to a nullable related entity class', function (): void {
        $entities = $this->collector->collect();
        $user = $entities->filter(fn(EntityComponent $e): bool => $e->name === User::class)->first();

        $relations = $user->getRelations();

        expect($relations)->toHaveKey('post');
        expect($relations['post'])->toBeInstanceOf(ClassType::class);
        expect($relations['post']->value)->toBe(Post::class);
        expect($relations['post']->isNullable())->toBeTrue();
    });
});

describe('entity lookup', function (): void {
    it('can get a specific entity by name', function (): void {
        $this->collector->collect();

        $user = $this->collector->get(User::class);

        expect($user)->not->toBeNull();
        expect($user->name)->toBe(User::class);
    });

    it('returns null for non-existent entities', function (): void {
        $this->collector->collect();

        $result = $this->collector->get('NonExistent\\Entity');

        expect($result)->toBeNull();
    });
});

describe('relations are never eager', function (): void {
    // CakePHP has no static eager loading: associations always load lazily,
    // so every relation resolves as not required.
    it('marks comment relations as not required', function (): void {
        $entities = $this->collector->collect();
        $comment = $entities->filter(fn(EntityComponent $e): bool => $e->name === Comment::class)->first();

        $relations = $comment->getRelations();

        expect($relations)->toHaveKey('post');
        expect($relations['post']->required)->toBeFalse();
    });

    it('marks post relations as not required', function (): void {
        $entities = $this->collector->collect();
        $post = $entities->filter(fn(EntityComponent $e): bool => $e->name === Post::class)->first();

        $relations = $post->getRelations();

        expect($relations)->toHaveKey('user');
        expect($relations['user']->required)->toBeFalse();
    });

    it('keeps snake_case relation names from the association alias', function (): void {
        $entities = $this->collector->collect();
        $comment = $entities->filter(fn(EntityComponent $e): bool => $e->name === Comment::class)->first();

        $relations = $comment->getRelations();

        expect($relations)->toHaveKey('authored_by');
        expect($relations['authored_by']->required)->toBeFalse();
    });
});

describe('serialization visibility', function (): void {
    it('captures the $_hidden list from the entity', function (): void {
        $entities = $this->collector->collect();
        $user = $entities->filter(fn(EntityComponent $e): bool => $e->name === User::class)->first();

        expect($user->getHidden())->toBe(['password', 'remember_token']);
    });

    it('captures the $_virtual list as appends', function (): void {
        $entities = $this->collector->collect();
        $visibility = $entities->filter(fn(EntityComponent $e): bool => $e->name === Visibility::class)->first();

        expect($visibility->getAppends())->toBe(['display_name']);
    });

    it('defaults visibility lists to empty arrays when undefined', function (): void {
        $entities = $this->collector->collect();
        $comment = $entities->filter(fn(EntityComponent $e): bool => $e->name === Comment::class)->first();

        expect($comment->getHidden())->toBe([]);
        expect($comment->getAppends())->toBe([]);
    });

    it('filters $_hidden attributes out of visibleProperties()', function (): void {
        $entities = $this->collector->collect();
        $user = $entities->filter(fn(EntityComponent $e): bool => $e->name === User::class)->first();

        $visible = $user->visibleProperties();

        expect($visible)->not->toHaveKey('password');
        expect($visible)->not->toHaveKey('remember_token');
        expect($visible)->toHaveKey('email');
    });

    it('exposes everything except hidden without a whitelist in CakePHP', function (): void {
        $entities = $this->collector->collect();
        $visibility = $entities->filter(fn(EntityComponent $e): bool => $e->name === Visibility::class)->first();

        $visible = $visibility->visibleProperties();

        expect(array_keys($visible))->toEqualCanonicalizing(['id', 'name', 'secret', 'internal_note', 'display_name']);
    });

    it('captures hidden list from the entity', function (): void {
        $entities = $this->collector->collect();
        $model = $entities->filter(fn(EntityComponent $e): bool => $e->name === AttributeVisibility::class)->first();

        expect($model->getHidden())->toEqualCanonicalizing(['remember_token', 'password']);
    });

    it('captures appends list from the entity virtuals', function (): void {
        $entities = $this->collector->collect();
        $model = $entities->filter(fn(EntityComponent $e): bool => $e->name === AttributeVisibility::class)->first();

        expect($model->getAppends())->toEqualCanonicalizing(['avatar_url', 'full_name']);
    });

    it('drops a relation pointing at a marked entity', function (): void {
        $entities = $this->collector->collect();
        $vault = $entities->filter(fn(EntityComponent $e): bool => $e->name === Vault::class)->first();

        expect($vault)->not->toBeNull();
        expect($vault->getRelations())->toBe([]);
    });

    it('drops a marked entity', function (): void {
        $entities = $this->collector->collect();

        expect($entities->filter(fn(EntityComponent $e): bool => $e->name === SecretModel::class)->first())->toBeNull();
    });
});

describe('table-backed coverage', function (): void {
    it('covers tables through their entities', function (): void {
        $entities = $this->collector->collect();
        $names = $entities->map(fn(EntityComponent $e): string => $e->name)->toArray();

        expect($names)->toContain(User::class, Post::class, Comment::class);
    });

    it('finds entities with docblock bindings', function (): void {
        $entities = $this->collector->collect();

        expect($entities->filter(fn(EntityComponent $e): bool => $e->name === DocBlockBinding::class)->first())->not->toBeNull();
    });

    it('keeps audit entries resolvable through the table', function (): void {
        $entities = $this->collector->collect();

        expect($entities->filter(fn(EntityComponent $e): bool => $e->name === AuditEntry::class)->first())->not->toBeNull();
    });
});
