<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

use Crustum\Investigator\Type\Contract\Type;

/**
 * Resource response shape.
 */
class ResourceResponse
{
    /**
     * @param string $resourceClass Resource class name
     * @param \Crustum\Investigator\Type\Contract\Type|array<string, mixed> $data Payload
     * @param bool $isCollection Whether the response is a collection
     * @param string|null $wrap Wrapper key
     * @param array<string, mixed> $additional Additional members
     */
    public function __construct(
        public readonly string $resourceClass,
        public readonly array|Type $data,
        public readonly bool $isCollection,
        public readonly ?string $wrap,
        public readonly array $additional = [],
    ) {
    }
}
