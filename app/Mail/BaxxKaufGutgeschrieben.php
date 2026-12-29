<?php

namespace App\Mail;

use App\Models\BaxxPurchase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Nachricht an das Mitglied, dass die gekauften Baxx auf dem Guthaben sind.
 */
class BaxxKaufGutgeschrieben extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public BaxxPurchase $purchase) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->purchase->baxx === 1 ? 'Dein Baxx ist da' : "Deine {$this->purchase->baxx} Baxx sind da",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.baxx.gutgeschrieben',
            with: ['rewardsUrl' => route('rewards.index')],
        );
    }
}
