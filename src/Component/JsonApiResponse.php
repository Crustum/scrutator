<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

/**
 * JSON API resource response shape.
 */
class JsonApiResponse
{
    /**
     * @param string $resourceClass Resource class name
     * @param array<string, mixed> $attributes Attributes
     * @param array<string, mixed> $relationships Relationships
     * @param array<string, mixed> $links Links
     * @param array<string, mixed> $meta Meta
     * @param bool $isCollection Whether the response is a collection
     * @param array<string, mixed> $additional Additional members
     */
    public function __construct(
        public readonly string $resourceClass,
        public readonly array $attributes,
        public readonly array $relationships,
        public readonly array $links,
        public readonly array $meta,
        public readonly bool $isCollection,
        public readonly array $additional = [],
    ) {
    }
}
