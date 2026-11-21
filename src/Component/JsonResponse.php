<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

/**
 * Plain JSON response shape.
 */
class JsonResponse
{
    /**
     * @param array<string, mixed> $data Response data
     */
    public function __construct(
        public readonly array $data,
    ) {
    }
}
