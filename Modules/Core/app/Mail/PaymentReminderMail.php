<?php

namespace Modules\Core\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Settlement\Models\Settlement;

class PaymentReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Settlement $settlement,
        public readonly string $senderName,
        public readonly string $tripUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Reminder: {$this->settlement->trip->name} – pay {$this->settlement->receiver->display_name}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'core::mail.payment-reminder');
    }
}
