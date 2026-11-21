<?php
declare(strict_types=1);

namespace TestApp\Controller;

use TestApp\Form\ContactForm;

/**
 * Form validation scan target.
 */
class FormController
{
    /**
     * Handle a contact submission.
     *
     * @param \TestApp\Form\ContactForm $form Contact form
     * @return void
     */
    public function contact(ContactForm $form): void
    {
    }
}
