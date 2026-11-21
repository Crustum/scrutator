<?php
declare(strict_types=1);

namespace TestApp\Http\Resource;

/**
 * User JSON resource scan target.
 */
class UserResource
{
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
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'email' => $this->resource->email,
        ];
    }
}
