<?php

namespace App\Livewire\Admin\Rfqs;

use App\Enums\RfqStatus;
use App\Exceptions\RfqRuleViolation;
use App\Models\Rfq;
use App\Models\User;
use App\Services\RfqWorkflow;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.admin')]
class Show extends Component
{
    #[Locked]
    public int $rfqId;

    public string $targetStatus = '';

    public string $statusNote = '';

    public string $assigneeId = '';

    public string $internalNotes = '';

    public string $contactNote = '';

    public ?string $notice = null;

    public ?string $errorMessage = null;

    public function mount(Rfq $rfq): void
    {
        $this->authorize('view', $rfq);

        $this->rfqId = $rfq->id;
        $this->assigneeId = (string) $rfq->assigned_user_id;
        if (Auth::user()->can('viewInternalNotes', $rfq)) {
            $this->internalNotes = (string) $rfq->internal_notes;
        }
    }

    /**
     * Re-read on every request, still inside the user's data scope (a reassignment removes access immediately).
     */
    #[Computed]
    public function rfq(): Rfq
    {
        $rfq = Rfq::query()
            ->visibleTo(Auth::user())
            ->with(['items.product:id,name,slug', 'attachments', 'assignedUser:id,name', 'activities'])
            ->findOrFail($this->rfqId);

        $this->authorize('view', $rfq);

        return $rfq;
    }

    /**
     * Names for users referenced in the timeline (actors and PIC ids), including deleted accounts.
     *
     * @return Collection<int, string>
     */
    #[Computed]
    public function userNames(): Collection
    {
        $activities = $this->rfq->activities;
        $ids = $activities->pluck('user_id')
            ->merge($activities->where('activity_type', 'assigned')->flatMap(fn ($activity): array => [$activity->old_value, $activity->new_value]))
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique();

        return User::withTrashed()->whereKey($ids)->pluck('name', 'id');
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function assigneeOptions(): Collection
    {
        return Auth::user()->can('assign', $this->rfq) ? app(RfqWorkflow::class)->eligibleAssignees() : collect();
    }

    public function changeStatus(RfqWorkflow $workflow): void
    {
        $rfq = $this->rfq;
        $this->authorize('updateStatus', $rfq);

        $this->validate([
            'targetStatus' => ['required', Rule::enum(RfqStatus::class)],
            'statusNote' => ['nullable', 'string', 'max:2000'],
        ], ['targetStatus.required' => 'Pilih status tujuan.']);

        $this->attempt(function () use ($workflow, $rfq): string {
            $updated = $workflow->changeStatus($rfq, RfqStatus::from($this->targetStatus), $this->statusNote, Auth::user());
            $this->reset('targetStatus', 'statusNote');

            return "Status diubah menjadi {$updated->status->label()}.";
        });
    }

    public function assign(RfqWorkflow $workflow): void
    {
        $rfq = $this->rfq;
        $this->authorize('assign', $rfq);

        $this->validate(['assigneeId' => ['nullable', 'regex:/^\d*$/']]);
        $assignee = $this->assigneeId === '' ? null : User::query()->find((int) $this->assigneeId);
        if ($this->assigneeId !== '' && $assignee === null) {
            $this->addError('assigneeId', 'Pengguna tidak ditemukan.');

            return;
        }

        $this->attempt(function () use ($workflow, $rfq, $assignee): string {
            $workflow->assign($rfq, $assignee, Auth::user());

            return $assignee === null ? 'PIC dilepas.' : "PIC ditetapkan: {$assignee->name}.";
        });
    }

    public function saveInternalNotes(RfqWorkflow $workflow): void
    {
        $rfq = $this->rfq;
        $this->authorize('viewInternalNotes', $rfq);

        $this->validate(['internalNotes' => ['nullable', 'string', 'max:10000']]);

        $this->attempt(fn (): string => $workflow->updateInternalNotes($rfq, $this->internalNotes, Auth::user())
            ? 'Catatan internal disimpan.'
            : 'Catatan internal tidak berubah.');
    }

    public function recordContact(RfqWorkflow $workflow): void
    {
        $rfq = $this->rfq;
        $this->authorize('updateStatus', $rfq);

        $this->validate(['contactNote' => ['nullable', 'string', 'max:2000']]);

        $this->attempt(function () use ($workflow, $rfq): string {
            $workflow->recordCustomerContact($rfq, $this->contactNote, Auth::user());
            $this->reset('contactNote');

            return 'Kontak dengan pelanggan dicatat.';
        });
    }

    public function render()
    {
        return view('livewire.admin.rfqs.show', [
            'reasonRequired' => array_map(fn (RfqStatus $status): string => $status->value, RfqWorkflow::REASON_REQUIRED),
        ])->title($this->rfq->rfq_number);
    }

    /**
     * @param  callable(): string  $action
     */
    private function attempt(callable $action): void
    {
        try {
            $this->notice = $action();
            $this->errorMessage = null;
        } catch (RfqRuleViolation $violation) {
            $this->errorMessage = $violation->getMessage();
            $this->notice = null;
        }

        unset($this->rfq, $this->userNames);
    }
}
