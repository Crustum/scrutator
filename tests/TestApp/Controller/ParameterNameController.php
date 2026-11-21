<?php
declare(strict_types=1);

namespace TestApp\Controller;

/**
 * Parameter name casing scan target.
 */
class ParameterNameController
{
    /**
     * Handle a camelCase parameter.
     *
     * @return void
     */
    public function camel(): void
    {
    }

    /**
     * Handle a StudlyCase parameter.
     *
     * @return void
     */
    public function studly(): void
    {
    }

    /**
     * Handle a snake_case parameter.
     *
     * @return void
     */
    public function snake(): void
    {
    }

    /**
     * Handle a SCREAMING_SNAKE_CASE parameter.
     *
     * @return void
     */
    public function screamingSnake(): void
    {
    }
}
