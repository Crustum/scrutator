<?php
declare(strict_types=1);

namespace TestApp\Form;

use Cake\Form\Form;

/**
 * Contact form scan target.
 */
class ContactForm extends Form
{
    /**
     * Validation rules.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string'],
            'email' => 'required|email',
        ];
    }
}
