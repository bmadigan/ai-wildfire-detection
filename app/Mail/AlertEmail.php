<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Alert;
use App\Models\Asset;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * AlertEmail Mailable
 *
 * Sends wildfire alert notifications with template-based narratives.
 */
class AlertEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Alert $alert,
        public Asset $asset
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $severity = strtoupper($this->alert->severity);
        $distanceKm = round($this->alert->distance_km, 1);

        return new Envelope(
            subject: "Wildfire detection near {$this->asset->name}: {$severity} at {$distanceKm} km",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            text: 'emails.alert-text',
            with: [
                'alert' => $this->alert,
                'asset' => $this->asset,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
