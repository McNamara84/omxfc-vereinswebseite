<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MaddraxikonRefreshFailed extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, string>  $failures  Fehlermeldung je Serienname
     * @param  list<string>  $updatedSeries
     */
    public function __construct(
        public array $failures,
        public array $updatedSeries,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Romandaten konnten nicht vollständig aktualisiert werden',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.maddraxikon.refresh-failed',
        );
    }
}
