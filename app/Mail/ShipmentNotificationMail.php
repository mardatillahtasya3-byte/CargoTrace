<?php

namespace App\Mail;

use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ShipmentNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Shipment $shipment,
        public string $alertTitle,
        public string $alertMessage,
        public string $alertType = 'INFO'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[CargoTrace] {$this->alertTitle} — {$this->shipment->shipment_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.shipment_notification',
        );
    }
}
