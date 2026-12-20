<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\User;
use App\Services\WebsiteFeedback\FeedbackSubmissionThrottle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('it limits successful submissions per user for one hour', function (): void {
    config(['feedback.rate_limit_per_hour' => 1]);
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $throttle = app(FeedbackSubmissionThrottle::class);
    $reservation = $throttle->reserve($user);
    expect($reservation)->not->toBeNull()
        ->and(app(FeedbackSubmissionThrottle::class)->reserve($user))->toBeNull()
        ->and($throttle->reserve($otherUser))->not->toBeNull()
        ->and($throttle->key($user))->toBe('website-feedback:user:'.$user->id);
    $this->travel(1)->hour();
    expect($throttle->reserve($user))->not->toBeNull();
    $reservation->release();
    expect($throttle->reserve($user))->toBeNull();
});

test('a failed delivery frees only its own slot', function (): void {
    config(['feedback.rate_limit_per_hour' => 2]);
    $user = User::factory()->create();
    $throttle = app(FeedbackSubmissionThrottle::class);
    $first = $throttle->reserve($user);
    expect($throttle->reserve($user))->not->toBeNull()
        ->and($throttle->reserve($user))->toBeNull();
    $first->release();
    expect($throttle->reserve($user))->not->toBeNull()
        ->and($throttle->reserve($user))->toBeNull();
});
