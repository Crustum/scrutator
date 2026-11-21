<?php
declare(strict_types=1);

namespace TestApp\Controller;

use stdClass;
use TestApp\Http\Resource\UserJsonApiResource;
use TestApp\Http\Resource\UserResource;
use TestApp\Model\Entity\User;
use TestApp\Support\CheckoutSummary;

/**
 * Resource response scan target.
 */
class ResourceController
{
    /**
     * Show a user resource.
     *
     * @param \TestApp\Model\Entity\User $user User
     * @return \TestApp\Http\Resource\UserResource
     */
    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    /**
     * List user resources.
     *
     * @return array<int, \TestApp\Http\Resource\UserResource>
     */
    public function index(): array
    {
        return [new UserResource(new User())];
    }

    /**
     * Show a user as a base resource.
     *
     * @param \TestApp\Model\Entity\User $user User
     * @return \TestApp\Http\Resource\UserResource
     */
    public function showAsBase(User $user): UserResource
    {
        return new UserResource($user);
    }

    /**
     * Show a user as JSON:API.
     *
     * @param \TestApp\Model\Entity\User $user User
     * @return \TestApp\Http\Resource\UserJsonApiResource
     */
    public function jsonApi(User $user): UserJsonApiResource
    {
        return new UserJsonApiResource($user);
    }

    /**
     * Checkout summary payload.
     *
     * @return \TestApp\Support\CheckoutSummary
     */
    public function summary(): CheckoutSummary
    {
        return new CheckoutSummary(100, 'USD');
    }

    /**
     * Plain object payload.
     *
     * @return \stdClass
     */
    public function plain(): stdClass
    {
        return new stdClass();
    }
}
