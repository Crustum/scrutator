<?php
declare(strict_types=1);

namespace TestApp\Form;

use Cake\Form\Form;
use Cake\Validation\Validator;

/**
 * Form scan target using the validationDefault DSL.
 */
class SignupForm extends Form
{
    /**
     * Validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->requirePresence('name')
            ->notEmptyString('name');

        $validator
            ->allowEmptyString('nickname');

        return $validator;
    }
}
