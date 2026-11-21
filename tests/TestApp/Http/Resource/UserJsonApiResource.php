<?php
declare(strict_types=1);

namespace TestApp\Http\Resource;

/**
 * User JSON:API resource scan target.
 */
class UserJsonApiResource
{
    /**
     * Resource type.
     *
     * @var string
     */
    public static string $type = 'users';

    /**
     * @param mixed $resource Wrapped resource
     */
    public function __construct(protected mixed $resource)
    {
    }

    /**
     * Convert the resource to an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->resource->name,
            'email' => $this->resource->email,
        ];
    }

    /**
     * Extra top-level members.
     *
     * @return array<string, mixed>
     */
    public function with(): array
    {
        return [
            'version' => '1.0',
        ];
    }
}
