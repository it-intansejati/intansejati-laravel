<?php

namespace App\Policies;

use App\Models\ArticleCategory;
use App\Models\User;

/**
 * The catalogue has no separate taxonomy permissions (07:70-74): managing article categories
 * falls under articles.update, deleting/restoring under articles.delete.
 */
class ArticleCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('articles.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('articles.update');
    }

    public function update(User $user, ArticleCategory $category): bool
    {
        return $user->hasPermission('articles.update');
    }

    public function delete(User $user, ArticleCategory $category): bool
    {
        return $user->hasPermission('articles.delete');
    }

    public function restore(User $user, ArticleCategory $category): bool
    {
        return $user->hasPermission('articles.delete');
    }

    /**
     * Permanent deletion is not offered (FK RESTRICT from articles).
     */
    public function forceDelete(User $user, ArticleCategory $category): bool
    {
        return false;
    }
}
