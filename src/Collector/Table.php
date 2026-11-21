<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Cake\Collection\CollectionInterface;
use Cake\ORM\Table as CakeTable;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Scrutator\Component\Validator;

/**
 * Cake table collector.
 *
 * Validation rules live in `Table::validationDefault()` and reach the
 * generator through the investigator, which records the validator DSL.
 * This collector never touches the database: column types stay with the
 * baked `@property` docs, only rules come from analysis.
 */
class Table extends Collector
{
    use BuildsValidatorTrait;

    /**
     * @param \Crustum\Investigator\Analyzer\Analyzer $analyzer Analyzer
     */
    public function __construct(protected Analyzer $analyzer)
    {
    }

    /**
     * @return \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\Validator> Collected validators keyed by table
     */
    public function collect(): CollectionInterface
    {
        $validators = [];

        foreach ($this->inventory()->classesExtending(CakeTable::class) as $table) {
            if (!class_exists($table)) {
                continue;
            }

            $validator = $this->get($table);

            if ($validator instanceof Validator) {
                $validators[$table] = $validator;
            }
        }

        return collection($validators);
    }

    /**
     * Build the validator straight from a table class.
     *
     * @param class-string $table Table class name
     * @return \Crustum\Scrutator\Component\Validator|null
     */
    public function get(string $table): ?Validator
    {
        if (!class_exists($table) || !is_subclass_of($table, CakeTable::class, true)) {
            return null;
        }

        $analyzed = $this->analyzer->analyzeClass($table)->result();

        if (!$analyzed instanceof ClassLikeResult || !$analyzed->hasMethod('validationDefault')) {
            return null;
        }

        $method = $analyzed->getMethod('validationDefault');

        if (!$method instanceof MethodResult || count($method->validationRules()) === 0) {
            return null;
        }

        return new Validator($this->mapped($method->validationRules()));
    }
}
