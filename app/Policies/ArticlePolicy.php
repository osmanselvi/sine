<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    public function view(?User $user, Article $article): bool
    {
        if ($article->status === null || $article->status === 'approved') {
            return true;
        }

        return $user !== null
            && ($user->canApproveContent() || $article->user_id === $user->id);
    }

    public function update(User $user, Article $article): bool
    {
        return $user->canApproveContent() || $article->user_id === $user->id;
    }

    public function delete(User $user, Article $article): bool
    {
        return $this->update($user, $article);
    }
}
