<?php
declare(strict_types=1);

namespace TestApp\Controller;

use Cake\Controller\Controller;

/**
 * Controller with a trait-provided action.
 */
class TraitActionController extends Controller
{
    use VerifyTrait;

    /**
     * Plain GET action.
     *
     * @return void
     */
    public function index(): void
    {
    }
}
