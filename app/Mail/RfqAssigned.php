<?php

namespace App\Mail;

use App\Models\Rfq;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells a user that an RFQ was assigned to them (08 §Notifikasi: "Email ke Sales Manager/PIC").
 */
class RfqAssigned extends Mailable
{
    public function __construct(public Rfq $rfq) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "RFQ {$this->rfq->rfq_number} ditugaskan kepada Anda");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.rfq-assigned');
    }
}
