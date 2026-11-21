<?php
declare(strict_types=1);

namespace TestApp\Controller;

/**
 * Trait-provided action scan target, mirroring vendor plugin traits
 * (CakeDC Users) whose methods carry the verbs.
 */
trait VerifyTrait
{
    /**
     * Restrictive verb action declared in a trait.
     *
     * @return void
     */
    public function verify(): void
    {
        $this->request->allowMethod(['get', 'post']);
    }
}
