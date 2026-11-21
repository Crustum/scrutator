<?php
declare(strict_types=1);

use Crustum\Scrutator\Collector\BuildsValidatorTrait;
use Crustum\Scrutator\Validation\EnumRule;
use Crustum\Scrutator\Validation\Rule;
use TestApp\Enum\Status;

describe('Rule class', function (): void {
    it('can be instantiated with a rule array', function (): void {
        $rule = new Rule(['required', []]);

        expect($rule->rule())->toBe('required');
    });

    it('returns the rule identifier', function (): void {
        $rule = new Rule(['string', []]);

        expect($rule->rule())->toBe('string');
    });

    it('returns rule parameters', function (): void {
        $rule = new Rule(['max', ['value' => 255]]);

        expect($rule->getParams())->toBe(['value' => 255]);
    });

    it('checks if rule matches an identifier', function (): void {
        $rule = new Rule(['required', []]);

        expect($rule->is('required'))->toBeTrue();
        expect($rule->is('string'))->toBeFalse();
    });

    it('detects enum rules', function (): void {
        $enumRule = new EnumRule(Status::class);
        $rule = new Rule([$enumRule, []]);

        expect($rule->isEnum())->toBeTrue();
    });

    it('returns false for non-enum rules', function (): void {
        $rule = new Rule(['required', []]);

        expect($rule->isEnum())->toBeFalse();
    });

    it('detects when rule has parameters', function (): void {
        $ruleWithParams = new Rule(['max', ['value' => 255, 'other' => true]]);
        $ruleWithOneParam = new Rule(['array', ['only' => 'one']]);
        $ruleWithoutParams = new Rule(['required', []]);

        expect($ruleWithParams->hasParams())->toBeTrue();
        expect($ruleWithOneParam->hasParams())->toBeTrue();
        expect($ruleWithoutParams->hasParams())->toBeFalse();
    });
});

describe('validator mapping', function (): void {
    it('wraps enum rules naming an enum class in a marker', function (): void {
        $mapper = new class {
            use BuildsValidatorTrait;

            /**
             * @param array<string, mixed> $fields Rules by field
             * @return array<string, list<\Crustum\Scrutator\Validation\Rule>>
             */
            public function run(array $fields): array
            {
                return $this->mapped($fields);
            }
        };

        $rules = $mapper->run(['status' => [['Enum', [Status::class]]]]);

        expect($rules['status'][0]->isEnum())->toBeTrue();
        expect($rules['status'][0]->rule())->toBeInstanceOf(EnumRule::class);
        expect($rules['status'][0]->rule()->enum)->toBe(Status::class);
    });

    it('leaves enum rules without an enum class unwrapped', function (): void {
        $mapper = new class {
            use BuildsValidatorTrait;

            /**
             * @param array<string, mixed> $fields Rules by field
             * @return array<string, list<\Crustum\Scrutator\Validation\Rule>>
             */
            public function run(array $fields): array
            {
                return $this->mapped($fields);
            }
        };

        $rules = $mapper->run(['status' => [['Enum', []]]]);

        expect($rules['status'][0]->isEnum())->toBeFalse();
        expect($rules['status'][0]->rule())->toBe('Enum');
    });
});
