<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class MitgliedAntragEingereicht extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Gültigkeit des Bestätigungslinks. Erst nach der Bestätigung erfährt der
     * Vorstand vom Antrag, daher darf der Link nicht zu früh ablaufen.
     */
    public const int VERIFICATION_LINK_VALID_DAYS = 7;

    /**
     * Create a new message instance.
     */
    public function __construct(public User $user) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Mailadresse bestätigen',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.mitglied.antrag-eingereicht',
            with: [
                'user' => $this->user,
                'validDays' => self::VERIFICATION_LINK_VALID_DAYS,
                'verificationUrl' => URL::temporarySignedRoute(
                    'verification.verify.de',
                    now()->addDays(self::VERIFICATION_LINK_VALID_DAYS),
                    [
                        'id' => $this->user->id,
                        'hash' => sha1($this->user->email),
                    ]
                ),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
