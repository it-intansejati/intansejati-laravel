<?php

namespace App\Services;

use App\Enums\RfqStatus;
use App\Exceptions\RfqRuleViolation;
use App\Models\Rfq;
use App\Models\RfqActivity;
use App\Models\RfqAttachment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The only place that changes an RFQ after submission (08 §Status dan transisi, §Keputusan PIC utama).
 *
 * Every change runs in a transaction on a locked row and appends one rfq_activities record.
 * Authorization (permission + data scope) is checked by the caller through RfqPolicy.
 */
class RfqWorkflow
{
    /** Statuses that must carry a reason in the activity note (08 §Workflow step 9). */
    public const REASON_REQUIRED = [RfqStatus::Rejected, RfqStatus::Cancelled];

    public function __construct(private readonly StaffNotifier $notifier) {}

    public function changeStatus(Rfq $rfq, RfqStatus $target, ?string $note, User $actor): Rfq
    {
        $note = $this->cleanNote($note);
        if ($note === null && in_array($target, self::REASON_REQUIRED, true)) {
            throw new RfqRuleViolation("Status {$target->label()} memerlukan alasan.");
        }

        return DB::transaction(function () use ($rfq, $target, $note, $actor): Rfq {
            $locked = $this->lock($rfq);

            if (! $locked->status->canTransitionTo($target)) {
                throw new RfqRuleViolation("Status tidak dapat diubah dari {$locked->status->label()} ke {$target->label()}.");
            }

            $from = $locked->status;
            $locked->update(['status' => $target]);
            $this->record($locked, RfqActivity::STATUS_CHANGED, $actor, $from->value, $target->value, $note);

            return $locked;
        });
    }

    /**
     * Sets, replaces or releases (null) the single primary PIC.
     */
    public function assign(Rfq $rfq, ?User $assignee, User $actor): Rfq
    {
        if ($assignee !== null && ! $this->isEligibleAssignee($assignee)) {
            throw new RfqRuleViolation('PIC harus pengguna aktif dengan akses RFQ.');
        }

        $changed = false;
        $updated = DB::transaction(function () use ($rfq, $assignee, $actor, &$changed): Rfq {
            $locked = $this->lock($rfq);
            $fromId = $locked->assigned_user_id;
            $toId = $assignee?->getKey();

            if ($fromId === $toId) {
                return $locked;
            }

            $locked->update(['assigned_user_id' => $toId]);
            $this->record($locked, RfqActivity::ASSIGNED, $actor, $fromId !== null ? (string) $fromId : null, $toId !== null ? (string) $toId : null);
            $changed = true;

            return $locked;
        });

        if ($changed && $assignee !== null) {
            $this->notifier->rfqAssigned($updated, $assignee);
        }

        return $updated;
    }

    /**
     * The editable summary note. The activity only records that it changed, not its content (O8: no PII duplication).
     */
    public function updateInternalNotes(Rfq $rfq, ?string $notes, User $actor): bool
    {
        $notes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

        return DB::transaction(function () use ($rfq, $notes, $actor): bool {
            $locked = $this->lock($rfq);
            if ($locked->internal_notes === $notes) {
                return false;
            }

            $locked->update(['internal_notes' => $notes]);
            $this->record($locked, RfqActivity::INTERNAL_NOTE_ADDED, $actor);

            return true;
        });
    }

    public function recordCustomerContact(Rfq $rfq, ?string $note, User $actor): void
    {
        DB::transaction(function () use ($rfq, $note, $actor): void {
            $this->record($this->lock($rfq), RfqActivity::CONTACTED_CUSTOMER, $actor, note: $this->cleanNote($note));
        });
    }

    public function recordAttachmentDownload(RfqAttachment $attachment, User $actor): void
    {
        RfqActivity::create([
            'rfq_id' => $attachment->rfq_id,
            'user_id' => $actor->getKey(),
            'activity_type' => RfqActivity::ATTACHMENT_DOWNLOADED,
            'new_value' => (string) $attachment->getKey(),
        ]);
    }

    /**
     * @param  Collection<int, int>  $rfqIds
     */
    public function recordExport(Collection $rfqIds, User $actor): void
    {
        $now = now();

        $rfqIds->chunk(500)->each(function (Collection $chunk) use ($actor, $now): void {
            RfqActivity::query()->insert($chunk->map(fn (int $rfqId): array => [
                'rfq_id' => $rfqId,
                'user_id' => $actor->getKey(),
                'activity_type' => RfqActivity::EXPORTED,
                'created_at' => $now,
            ])->values()->all());
        });
    }

    /**
     * Active users that hold rfqs.view (directly through an active role, or as Super Admin).
     *
     * @return Collection<int, User>
     */
    public function eligibleAssignees(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->with('roles.permissions')
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user): bool => $this->isEligibleAssignee($user))
            ->values();
    }

    public function isEligibleAssignee(User $user): bool
    {
        return ! $user->trashed() && $user->is_active && $user->hasPermission('rfqs.view');
    }

    private function lock(Rfq $rfq): Rfq
    {
        return Rfq::query()->whereKey($rfq->getKey())->lockForUpdate()->firstOrFail();
    }

    private function record(Rfq $rfq, string $type, User $actor, ?string $old = null, ?string $new = null, ?string $note = null): void
    {
        RfqActivity::create([
            'rfq_id' => $rfq->getKey(),
            'user_id' => $actor->getKey(),
            'activity_type' => $type,
            'old_value' => $old,
            'new_value' => $new,
            'note' => $note,
        ]);
    }

    private function cleanNote(?string $note): ?string
    {
        $note = $note !== null ? trim($note) : '';

        return $note === '' ? null : mb_substr($note, 0, 2000);
    }
}
