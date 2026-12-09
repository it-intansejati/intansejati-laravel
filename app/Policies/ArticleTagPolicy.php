<?php

namespace App\Policies;

use App\Models\ArticleTag;
use App\Models\User;

/**
 * Same mapping as article categories: articles.update to manage, articles.delete to delete/restore.
 */
class ArticleTagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('articles.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('articles.update');
    }

    public function update(User $user, ArticleTag $tag): bool
    {
        return $user->hasPermission('articles.update');
    }

    public function delete(User $user, ArticleTag $tag): bool
    {
        return $user->hasPermission('articles.delete');
    }

    public function restore(User $user, ArticleTag $tag): bool
    {
        return $user->hasPermission('articles.delete');
    }

    /**
     * Permanent deletion is not offered (it would cascade the article_tag pivot).
     */
    public function forceDelete(User $user, ArticleTag $tag): bool
    {
        return false;
    }
}
