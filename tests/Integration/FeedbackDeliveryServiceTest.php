<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Data\WebsiteFeedback\WebsiteFeedbackData;
use App\Enums\WebsiteFeedbackCategory;
use App\Mail\WebsiteFeedbackReceived;
use App\Services\WebsiteFeedback\FeedbackDeliveryService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->feedback = new WebsiteFeedbackData(
        category: WebsiteFeedbackCategory::Other,
        message: 'Eine ausreichend lange Rückmeldung.',
        pageTitle: 'Dashboard',
        pageUrl: 'https://maddrax-fanclub.de/dashboard',
        submittedAt: CarbonImmutable::now(),
    );
});

test('it queues one separately addressed mail per recipient', function (): void {
    Mail::fake();
    $feedback = $this->feedback;
    expect(app(FeedbackDeliveryService::class)->queue($feedback, ['admin@example.com', 'vorstand@example.com']))->toBeTrue();
    Mail::assertQueuedCount(2);
    Mail::assertQueued(WebsiteFeedbackReceived::class, fn (WebsiteFeedbackReceived $mail): bool => $mail->hasTo('admin@example.com') && ! $mail->hasTo('vorstand@example.com') && $mail->feedback === $feedback);
    Mail::assertQueued(WebsiteFeedbackReceived::class, fn (WebsiteFeedbackReceived $mail): bool => $mail->hasTo('vorstand@example.com') && ! $mail->hasTo('admin@example.com') && $mail->feedback === $feedback);
});

test('it reports a queue failure and still accepts feedback for the next recipient', function (): void {
    Exceptions::fake();
    Mail::shouldReceive('to')->once()->with('admin@example.com')->andReturnSelf();
    Mail::shouldReceive('queue')->once()->andThrow(new RuntimeException('First mail failed'));
    Mail::shouldReceive('to')->once()->with('vorstand@example.com')->andReturnSelf();
    Mail::shouldReceive('queue')->once()->andReturnNull();

    expect(app(FeedbackDeliveryService::class)->queue($this->feedback, ['admin@example.com', 'vorstand@example.com']))->toBeTrue();
    Exceptions::assertReported(RuntimeException::class);
    Exceptions::assertReportedCount(1);
});

test('it rejects feedback only when no mail was queued', function (): void {
    Exceptions::fake();
    Mail::shouldReceive('to')->twice()->andReturnSelf();
    Mail::shouldReceive('queue')->twice()->andThrow(new RuntimeException('Queue unavailable'));

    $delivery = app(FeedbackDeliveryService::class);
    expect($delivery->queue($this->feedback, []))->toBeFalse()
        ->and($delivery->queue($this->feedback, ['admin@example.com', 'vorstand@example.com']))->toBeFalse();
    Exceptions::assertReportedCount(2);
});
