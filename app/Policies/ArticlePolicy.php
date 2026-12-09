<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('articles.view');
    }

    public function view(User $user, Article $article): bool
    {
        return $user->hasPermission('articles.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('articles.create');
    }

    public function update(User $user, Article $article): bool
    {
        return $user->hasPermission('articles.update');
    }

    /**
     * Any status other than "draft" (and any change of status on an existing article) requires articles.publish.
     */
    public function publish(User $user, ?Article $article = null): bool
    {
        return $user->hasPermission('articles.publish');
    }

    public function delete(User $user, Article $article): bool
    {
        return $user->hasPermission('articles.delete');
    }

    public function restore(User $user, Article $article): bool
    {
        return $user->hasPermission('articles.delete');
    }

    /**
     * Permanent deletion is not offered in the CMS (soft delete keeps the slug reserved).
     */
    public function forceDelete(User $user, Article $article): bool
    {
        return false;
    }
}
