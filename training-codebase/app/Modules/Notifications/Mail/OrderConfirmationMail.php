<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Mail;

use App\Modules\Orders\Data\OrderSummary;
use App\Modules\Users\Data\CustomerData;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class OrderConfirmationMail extends Mailable
{
    public function __construct(
        public readonly CustomerData $customer,
        public readonly OrderSummary $order,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Order #{$this->order->id} received");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.order-confirmation', with: ['total' => $this->order->total->format()]);
    }
}
