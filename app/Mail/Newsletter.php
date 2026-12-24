<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\SentMessage;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class Newsletter extends Mailable
{
    use Queueable, SerializesModels;

    // Not promoted: jobs queued before a deployment lack these properties.
    public ?int $ausgabeId = null;

    public ?int $recipientId = null;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public string $subjectLine,
        public array $topics,
        ?int $ausgabeId = null,
        ?int $recipientId = null,
    ) {
        $this->ausgabeId = $ausgabeId;
        $this->recipientId = $recipientId;
    }

    /**
     * Log the mail server's queue ID, so a missing mail can be traced there.
     */
    public function send($mailer): ?SentMessage
    {
        $sentMessage = parent::send($mailer);

        if ($sentMessage instanceof SentMessage) {
            Log::notice('Newsletter vom Mailserver angenommen.', [
                'ausgabe_id' => $this->ausgabeId,
                'user_id' => $this->recipientId,
                'message_id' => $sentMessage->getMessageId(),
            ]);
        }

        return $sentMessage;
    }

    /**
     * Build the message.
     */
    public function build(): self
    {
        return $this->subject($this->subjectLine)
            ->view('emails.newsletter.postapoc');
    }
}
