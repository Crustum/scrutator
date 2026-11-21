<?php
declare(strict_types=1);

namespace TestApp\Controller;

use Cake\Controller\Controller;
use stdClass;
use TestApp\Attribute\Ignore;

/**
 * Cake controller scan target with verbs, params, and an ignored action.
 */
class ActionVerbsController extends Controller
{
    /**
     * Plain GET action.
     *
     * @return void
     */
    public function index(): void
    {
    }

    /**
     * Restrictive verb action.
     *
     * @return void
     */
    public function add(): void
    {
        $this->getRequest()->allowMethod(['post', 'put']);
    }

    /**
     * Additive verb check with URL parameters.
     *
     * @param string $term Search term
     * @param string $page Page number
     * @return void
     */
    public function search(string $term, string $page = '1'): void
    {
        if ($this->request->is('post')) {
            return;
        }
    }

    /**
     * Class-typed and variadic parameters never bind URL segments.
     *
     * @param string $id Record id
     * @param \stdClass $context Request context
     * @param string $format Response format
     * @return void
     */
    public function show(string $id, stdClass $context, string $format = 'json', string ...$rest): void
    {
    }

    /**
     * Ignored action scan target.
     *
     * @return void
     */
    #[Ignore]
    public function hidden(): void
    {
    }
}
