<?php

namespace App\Policies;

use App\Models\Interview;
use App\Models\User;

class InterviewPolicy
{
    public function view(?User $user, Interview $interview): bool
    {
        if ($interview->status === null || $interview->status === 'approved') {
            return true;
        }

        return $user !== null
            && ($user->canApproveContent() || $interview->user_id === $user->id);
    }

    public function update(User $user, Interview $interview): bool
    {
        return $user->canApproveContent() || $interview->user_id === $user->id;
    }

    public function delete(User $user, Interview $interview): bool
    {
        return $this->update($user, $interview);
    }
}
