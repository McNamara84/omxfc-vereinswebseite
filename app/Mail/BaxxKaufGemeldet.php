<?php

namespace App\Mail;

use App\Models\BaxxPurchase;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Hinweis an den Kassenwart, dass ein Mitglied eine Zahlung gemeldet hat.
 */
class BaxxKaufGemeldet extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public BaxxPurchase $purchase) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Baxx-Kauf {$this->purchase->number}: Zahlung prüfen");
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.baxx.gemeldet',
            with: [
                'memberName' => $this->memberName($this->purchase->user),
                'purchasesUrl' => route('admin.baxx-kaeufe.index'),
            ],
        );
    }

    // Bei PayPal steht der bürgerliche Name, deshalb gehört er neben den Anzeigenamen.
    private function memberName(?User $user): string
    {
        if (! $user instanceof User) {
            return 'Gelöschtes Konto';
        }

        $civilName = trim("{$user->vorname} {$user->nachname}");

        return $civilName === '' || $civilName === $user->name ? $user->name : "{$user->name} ({$civilName})";
    }
}
