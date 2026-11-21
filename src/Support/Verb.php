<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Support;

/**
 * HTTP verb with its actual and form-safe variants.
 */
class Verb
{
    /**
     * Form-safe variant (`get` or `post`).
     *
     * @var string
     */
    public readonly string $formSafe;

    /**
     * Actual verb in lowercase.
     *
     * @var string
     */
    public readonly string $actual;

    /**
     * @param string $verb HTTP verb
     */
    public function __construct(public string $verb)
    {
        $this->actual = strtolower($verb);
        $this->formSafe = in_array($this->actual, ['get', 'head', 'options'], true) ? 'get' : 'post';
    }
}
