<?php
declare(strict_types=1);

namespace TestApp\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Table fixture with validator DSL rules.
 */
class ArticlesTable extends Table
{
    /**
     * Validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator->scalar('title')->requirePresence('title', 'create')->notEmptyString('title');
        $validator->add('email', 'valid', ['rule' => 'email']);

        return $validator;
    }
}
