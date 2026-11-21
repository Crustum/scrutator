<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

use Crustum\Scrutator\Trait\HasFilePathTrait;

/**
 * Controller action with its URL parameters and verbs.
 *
 * Actions are the fallback-route counterpart of registered routes: templates
 * like `{controller}/{action}` never name a controller, so the callable
 * endpoints only exist once actions are paired with templates downstream.
 * Verbs come from the analyzed `allowMethod`/`is` calls, defaulting to GET.
 */
class ControllerAction
{
    use HasFilePathTrait;

    /**
     * @param class-string $class Fully qualified controller class name
     * @param string $action Action method name
     * @param string $controller Short controller name without the `Controller` suffix
     * @param string|null $plugin Plugin short name, null for the host app
     * @param string|null $prefix Routing prefix from the controller sub-namespace, null when none
     * @param array<int, string> $params Required action parameter names
     * @param array<int, string> $optionalParams Optional action parameter names
     * @param array<int, string> $methods Uppercase HTTP verbs the action responds to
     * @param int $line First line of the action method
     */
    public function __construct(
        public readonly string $class,
        public readonly string $action,
        public readonly string $controller,
        public readonly ?string $plugin = null,
        public readonly ?string $prefix = null,
        public readonly array $params = [],
        public readonly array $optionalParams = [],
        public readonly array $methods = ['GET'],
        public readonly int $line = 0,
    ) {
    }
}
