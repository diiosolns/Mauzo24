<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;
use App\Services\Tenancy\BusinessContext;

/**
 * Business profile management is restricted to the business OWNER
 * (business.userid). Switching only requires membership.
 */
class BusinessPolicy
{
    public function __construct(private BusinessContext $context) {}

    public function view(User $user, Business $business): bool
    {
        return $this->context->canAccess($business->businessid, $user);
    }

    public function switch(User $user, Business $business): bool
    {
        return $this->context->canAccess($business->businessid, $user);
    }

    public function update(User $user, Business $business): bool
    {
        return (int) $business->userid === (int) $user->id;
    }

    public function delete(User $user, Business $business): bool
    {
        return (int) $business->userid === (int) $user->id;
    }
}
