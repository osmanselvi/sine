<?php

namespace App\Policies;

use App\Models\Film;
use App\Models\User;

class FilmPolicy
{
    public function view(?User $user, Film $film): bool
    {
        if ($film->status === null || $film->status === 'approved') {
            return true;
        }

        return $user !== null
            && ($user->canApproveContent() || $film->created_by === $user->id);
    }

    public function update(User $user, Film $film): bool
    {
        return $user->canApproveContent()
            || ($film->created_by !== null && $film->created_by === $user->id);
    }

    public function delete(User $user, Film $film): bool
    {
        return $this->update($user, $film);
    }

    public function moderate(User $user): bool
    {
        return $user->canApproveContent();
    }
}
