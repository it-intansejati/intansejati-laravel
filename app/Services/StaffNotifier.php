<?php

namespace App\Services;

use App\Mail\ContactMessageReceived;
use App\Mail\RfqAssigned;
use App\Mail\RfqSubmitted;
use App\Models\ContactMessage;
use App\Models\Rfq;
use App\Models\Role;
use App\Models\User;
use App\Support\SettingsCatalog;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Internal email notifications (08 §Notifikasi, default O13: Sales Manager + PIC, no WhatsApp, no customer email).
 * A mail failure is reported but never breaks the submission or the admin action that triggered it.
 */
class StaffNotifier
{
    public function __construct(private readonly SiteSettings $settings) {}

    public function rfqSubmitted(Rfq $rfq): void
    {
        $salesManagers = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('slug', Role::SALES_MANAGER)->where('is_active', true))
            ->pluck('email')
            ->all();

        $this->send([...$salesManagers, ...$this->settingEmails('notify_rfq_emails')], new RfqSubmitted($rfq));
    }

    public function rfqAssigned(Rfq $rfq, User $assignee): void
    {
        if ($assignee->is_active) {
            $this->send([$assignee->email], new RfqAssigned($rfq));
        }
    }

    public function contactMessageReceived(ContactMessage $message): void
    {
        $this->send($this->settingEmails('notify_contact_emails'), new ContactMessageReceived($message));
    }

    /**
     * @return list<string>
     */
    private function settingEmails(string $key): array
    {
        return SettingsCatalog::splitEmails((string) $this->settings->get($key));
    }

    /**
     * @param  list<string>  $recipients
     */
    private function send(array $recipients, Mailable $mailable): void
    {
        $recipients = array_values(array_unique(array_map('mb_strtolower', array_filter($recipients))));
        if ($recipients === []) {
            return;
        }

        try {
            Mail::to($recipients)->send($mailable);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
