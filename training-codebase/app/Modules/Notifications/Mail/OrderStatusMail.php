<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Mail;

use App\Modules\Users\Data\CustomerData;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Short status e-mails: cancellation and failed payment.
 */
final class OrderStatusMail extends Mailable
{
    public function __construct(
        public readonly CustomerData $customer,
        public readonly int $orderId,
        public readonly string $headline,
        public readonly string $body,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Order #{$this->orderId}: {$this->headline}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.order-status');
    }
}
