<?php

namespace App\Mail;

use App\Models\Rfq;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Internal notice of a new RFQ. Deliberately minimal: the details stay behind the admin login.
 */
class RfqSubmitted extends Mailable
{
    public function __construct(public Rfq $rfq) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "RFQ baru {$this->rfq->rfq_number}");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.rfq-submitted');
    }
}
