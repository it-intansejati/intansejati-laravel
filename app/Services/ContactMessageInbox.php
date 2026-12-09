<?php

namespace App\Services;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Status changes for contact messages. "Handled" stamps who handled it and when; leaving "handled" clears the stamp.
 * Audit entries never contain the sender's personal data.
 */
class ContactMessageInbox
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function changeStatus(ContactMessage $message, string $status, User $actor): bool
    {
        if (! array_key_exists($status, ContactMessage::statusOptions())) {
            throw new InvalidArgumentException("Unknown contact message status [{$status}].");
        }

        return DB::transaction(function () use ($message, $status, $actor): bool {
            $locked = ContactMessage::query()->whereKey($message->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;
            if ($from === $status) {
                return false;
            }

            $locked->fill([
                'status' => $status,
                'handled_by' => $status === ContactMessage::STATUS_HANDLED ? $actor->getKey() : null,
                'handled_at' => $status === ContactMessage::STATUS_HANDLED ? now() : null,
            ])->save();

            $this->activityLogger->log('contact_messages.status_changed', $locked, ['from' => $from, 'to' => $status], causer: $actor);
            $message->setRawAttributes($locked->getAttributes(), true);

            return true;
        });
    }

    /**
     * Opening a new message marks it as read for users allowed to update it.
     */
    public function markReadOnOpen(ContactMessage $message, User $actor): void
    {
        if ($message->status === ContactMessage::STATUS_NEW && $actor->can('update', $message)) {
            $this->changeStatus($message, ContactMessage::STATUS_READ, $actor);
        }
    }
}
