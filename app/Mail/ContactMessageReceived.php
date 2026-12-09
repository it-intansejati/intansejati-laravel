<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Internal notice of a new contact message; the message itself stays behind the admin login.
 */
class ContactMessageReceived extends Mailable
{
    public function __construct(public ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pesan kontak baru dari website');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.contact-message-received');
    }
}
