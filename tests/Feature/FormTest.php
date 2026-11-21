<?php
declare(strict_types=1);

use Crustum\Scrutator\Collector\Form;
use Crustum\Scrutator\Component\Validator;
use TestApp\Controller\FormController;
use TestApp\Controller\HomeController;
use TestApp\Enum\Status;
use TestApp\Form\ContactForm;
use TestApp\Form\SignupForm;
use TestApp\Form\StatusesForm;

beforeEach(function (): void {
    scrutatorResetState();

    $this->collector = new Form(scrutatorAnalyzer());
    $this->collector->setAppPaths(testAppPath());
});

describe('form collection', function (): void {
    it('collects validators from form classes', function (): void {
        $validators = $this->collector->collect();

        expect($validators)->not->toBeEmpty();
        expect($validators->first())->toBeInstanceOf(Validator::class);
        expect(array_keys($validators->toArray()))->toContain(SignupForm::class);
    });
});

describe('form lookup', function (): void {
    it('builds a validator straight from a form class', function (): void {
        $validator = $this->collector->get(ContactForm::class);

        expect($validator)->toBeInstanceOf(Validator::class);
        expect(array_keys($validator->rules))->toEqualCanonicalizing(['name', 'email']);
    });

    it('builds a validator from validationDefault DSL', function (): void {
        $validator = $this->collector->get(SignupForm::class);

        expect($validator)->toBeInstanceOf(Validator::class);
        expect(array_keys($validator->rules))->toEqualCanonicalizing(['name', 'nickname']);
    });

    it('returns null for non-form classes', function (): void {
        expect($this->collector->get(FormController::class))->toBeNull();
    });

    it('marks enum rules on collected validators', function (): void {
        $validator = $this->collector->get(StatusesForm::class);

        expect($validator)->toBeInstanceOf(Validator::class);
        $rules = array_values(array_filter(
            $validator->rules['status_enum'],
            static fn($rule): bool => $rule->isEnum(),
        ));
        expect($rules)->toHaveCount(1);
        expect($rules[0]->rule()->enum)->toBe(Status::class);
    });
});

describe('route action validators', function (): void {
    it('builds a validator from a Form-typed action param', function (): void {
        $validator = $this->collector->getValidator([
            'controller' => FormController::class,
            'action' => 'contact',
        ]);

        expect($validator)->toBeInstanceOf(Validator::class);
        expect(array_keys($validator->rules))->toEqualCanonicalizing(['name', 'email']);
    });

    it('returns null for actions without validation', function (): void {
        $validator = $this->collector->getValidator([
            'controller' => HomeController::class,
            'action' => 'home',
        ]);

        expect($validator)->toBeNull();
    });
});
