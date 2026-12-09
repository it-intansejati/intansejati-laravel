<?php

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;

class ContactMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('contact_messages.view');
    }

    public function view(User $user, ContactMessage $message): bool
    {
        return $user->hasPermission('contact_messages.view');
    }

    /**
     * Changing the status (read, handled, spam, back to new).
     */
    public function update(User $user, ContactMessage $message): bool
    {
        return $user->hasPermission('contact_messages.update');
    }

    public function delete(User $user, ContactMessage $message): bool
    {
        return $user->hasPermission('contact_messages.delete');
    }

    public function restore(User $user, ContactMessage $message): bool
    {
        return $user->hasPermission('contact_messages.delete');
    }

    public function export(User $user): bool
    {
        return $user->hasPermission('contact_messages.export');
    }

    /**
     * Permanent deletion belongs to the retention/purge process (O1), not to the CMS.
     */
    public function forceDelete(User $user, ContactMessage $message): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }
}
