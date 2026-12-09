<?php

namespace App\Policies;

use App\Models\Rfq;
use App\Models\User;

/**
 * RFQ authorization = permission + data scope (07:5-10, 07:99-117).
 *
 * A user can act on an RFQ only if it is inside their scope: rfqs.view_all, or the RFQ is assigned to them.
 * RFQs are never deleted through CRUD (17:111); deletion is denied for everyone, Super Admin included,
 * because it is a business rule, not a permission.
 */
class RfqPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('rfqs.view');
    }

    public function view(User $user, Rfq $rfq): bool
    {
        return $user->hasPermission('rfqs.view') && $this->inScope($user, $rfq);
    }

    public function updateStatus(User $user, Rfq $rfq): bool
    {
        return $user->hasPermission('rfqs.update_status') && $this->inScope($user, $rfq);
    }

    public function viewInternalNotes(User $user, Rfq $rfq): bool
    {
        return $user->hasPermission('rfqs.view_internal') && $this->inScope($user, $rfq);
    }

    public function assign(User $user, Rfq $rfq): bool
    {
        return $user->hasPermission('rfqs.assign') && $user->hasPermission('rfqs.view_all');
    }

    public function downloadAttachment(User $user, Rfq $rfq): bool
    {
        return $user->hasPermission('rfqs.download_attachment') && $this->inScope($user, $rfq);
    }

    public function export(User $user): bool
    {
        return $user->hasPermission('rfqs.export');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Rfq $rfq): bool
    {
        return false;
    }

    public function restore(User $user, Rfq $rfq): bool
    {
        return false;
    }

    public function forceDelete(User $user, Rfq $rfq): bool
    {
        return false;
    }

    private function inScope(User $user, Rfq $rfq): bool
    {
        return $user->hasPermission('rfqs.view_all') || $rfq->isAssignedTo($user);
    }
}
