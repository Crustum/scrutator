<?php
declare(strict_types=1);

namespace TestApp\Controller;

use Cake\Controller\Controller;
use TestApp\Attribute\Ignore;

/**
 * Fully ignored Cake controller scan target.
 */
#[Ignore]
class MarkedController extends Controller
{
    /**
     * Return secret data.
     *
     * @return void
     */
    public function index(): void
    {
    }
}
