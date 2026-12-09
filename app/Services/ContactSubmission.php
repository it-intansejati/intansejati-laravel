<?php

namespace App\Services;

use App\Models\ContactMessage;

class ContactSubmission
{
    public function __construct(private readonly StaffNotifier $notifier) {}

    /**
     * @param  array{name: string, email: string, phone: ?string, subject: ?string, message: string, source_url: ?string, ip_hash: ?string}  $data
     */
    public function submit(array $data): ContactMessage
    {
        $message = ContactMessage::create([...$data, 'status' => ContactMessage::STATUS_NEW]);
        $this->notifier->contactMessageReceived($message);

        return $message;
    }
}
