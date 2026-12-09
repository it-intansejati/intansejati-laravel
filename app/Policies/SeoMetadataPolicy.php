<?php

namespace App\Policies;

use App\Models\SeoMetadata;
use App\Models\User;

class SeoMetadataPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('seo.view');
    }

    public function update(User $user, SeoMetadata $seoMetadata): bool
    {
        return $user->hasPermission('seo.update');
    }
}
