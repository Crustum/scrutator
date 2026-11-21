<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Cake\Collection\CollectionInterface;
use Cake\Form\Form as CakeForm;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Scrutator\Component\Validator;
use Crustum\Scrutator\Support\AnalyzesRoutesTrait;

/**
 * Cake form collector.
 *
 * Validation rules live in `Cake\Form\Form::rules()` and reach route actions
 * through Form-typed controller params, which the investigator merges into the
 * action result. There is no Cake equivalent of a FormRequest class.
 */
class Form extends Collector
{
    use AnalyzesRoutesTrait;
    use BuildsValidatorTrait;

    /**
     * @param \Crustum\Investigator\Analyzer\Analyzer $analyzer Analyzer
     */
    public function __construct(protected Analyzer $analyzer)
    {
    }

    /**
     * Collect validators keyed by form class from the scanned paths.
     *
     * @return \Cake\Collection\CollectionInterface<class-string, \Crustum\Scrutator\Component\Validator> Validators keyed by form class
     */
    public function collect(): CollectionInterface
    {
        /** @var array<class-string, \Crustum\Scrutator\Component\Validator> $validators */
        $validators = [];

        foreach ($this->inventory()->classesExtending(CakeForm::class) as $form) {
            if (!class_exists($form)) {
                continue;
            }

            $validator = $this->get($form);

            if ($validator instanceof Validator) {
                $validators[$form] = $validator;
            }
        }

        return collection($validators);
    }

    /**
     * Build the validator for a route action.
     *
     * @param array<string, mixed> $action Route action
     * @return \Crustum\Scrutator\Component\Validator|null
     */
    public function getValidator(array $action): ?Validator
    {
        $result = $this->analyzeRoute($action);

        if (!$result instanceof MethodResult || count($result->validationRules()) === 0) {
            return null;
        }

        return new Validator($this->mapped($result->validationRules()));
    }

    /**
     * Build the validator straight from a form class.
     *
     * Rules come from `rules()` and from the `validationDefault()` validator
     * DSL alike; Cake form classes in the wild use either spelling.
     *
     * @param class-string $form Form class name
     * @return \Crustum\Scrutator\Component\Validator|null
     */
    public function get(string $form): ?Validator
    {
        if (!class_exists($form) || !is_subclass_of($form, CakeForm::class, true)) {
            return null;
        }

        $analyzed = $this->analyzer->analyzeClass($form)->result();

        if (!$analyzed instanceof ClassLikeResult) {
            return null;
        }

        $fields = [];
        foreach (['rules', 'validationDefault'] as $methodName) {
            if (!$analyzed->hasMethod($methodName)) {
                continue;
            }

            $method = $analyzed->getMethod($methodName);

            if (!$method instanceof MethodResult) {
                continue;
            }

            foreach ($method->validationRules() as $key => $fieldRules) {
                foreach ((array)$fieldRules as $rule) {
                    $fields[$key][] = $rule;
                }
            }
        }

        if ($fields === []) {
            return null;
        }

        return new Validator($this->mapped($fields));
    }
}
