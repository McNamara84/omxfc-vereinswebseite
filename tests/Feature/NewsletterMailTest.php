<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\Newsletter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('newsletter mail renders markdown images and new greeting', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('newsletter-images/mailbild.jpg', 'mailbild');
    $mail = new Newsletter('Themenmail', [['key' => 'topic-1', 'title' => 'Thema', 'content' => "**Markdown** Inhalt\nZweite Zeile", 'images' => ['newsletter-images/mailbild.jpg']]]);
    $html = $mail->render();
    expect($html)->toContain('<strong>Markdown</strong>')
        ->toContain('Zweite Zeile')
        ->toContain(url('/storage/newsletter-images/mailbild.jpg'))
        ->toContain('Tuma sa feesa,<br>Tanja 1.Vorsitzende');
});

test('sent newsletter logs the mail server id without the address', function (): void {
    Log::spy();
    $sentMessage = Mail::to('mitglied@example.com')->sendNow(new Newsletter('Info', [['key' => 'topic-1', 'title' => 'A', 'content' => 'B']], 7, 42));
    Log::shouldHaveReceived('notice')->once()->with('Newsletter vom Mailserver angenommen.', [
        'ausgabe_id' => 7,
        'user_id' => 42,
        'message_id' => $sentMessage->getMessageId(),
    ]);
});

test('newsletter jobs queued before the tracing ids existed can still be sent', function (): void {
    // SerializesModels omits default values, so this payload matches an older job.
    $payload = serialize(new Newsletter('Info', [['key' => 'topic-1', 'title' => 'A', 'content' => 'B']]));
    expect($payload)->not->toContain('recipientId')->not->toContain('ausgabeId');
    $mail = unserialize($payload);
    expect($mail->recipientId)->toBeNull()
        ->and($mail->ausgabeId)->toBeNull()
        ->and(Mail::to('mitglied@example.com')->sendNow($mail))->not->toBeNull();
});
