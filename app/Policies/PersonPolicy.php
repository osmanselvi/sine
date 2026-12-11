<?php

namespace App\Policies;

use App\Models\Person;
use App\Models\User;

class PersonPolicy
{
    public function update(User $user, ?Person $person = null): bool
    {
        return $user->canApproveContent();
    }

    public function delete(User $user, Person $person): bool
    {
        return $user->canApproveContent();
    }
}
