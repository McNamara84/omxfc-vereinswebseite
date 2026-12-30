<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ImageVariant;
use App\Enums\UploadImageType;
use App\Models\User;
use App\Services\Images\UploadImageVariants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
    $path = UploadedFile::fake()->image('foto.jpg', 900, 600)->storeAs('profile-photos', 'foto.jpg', 'public');
    $this->member = $this->actingMember();
    $this->member->forceFill(['profile_photo_path' => $path])->save();
    $this->actingAs($this->member);
});

/** @return list<string|null> */
function profilePhotoSources(string $html, string $selector): array
{
    return new Crawler($html)->filter($selector)->each(fn (Crawler $image): ?string => $image->attr('src'));
}

test('navigation loads the small profile photo', function (): void {
    app(UploadImageVariants::class)->create('public', 'profile-photos/foto.jpg', UploadImageType::ProfilePhoto);
    $sources = profilePhotoSources($this->withoutVite()->get('/dashboard')->assertOk()->getContent(), '.mx-avatar img');
    expect($sources)->not->toBeEmpty()
        ->each->toEndWith('/storage/profile-photos/foto-small.webp');
});

test('navigation keeps the original until its variant exists', function (): void {
    $sources = profilePhotoSources($this->withoutVite()->get('/dashboard')->assertOk()->getContent(), '.mx-avatar img');
    expect($sources)->not->toBeEmpty()
        ->each->toEndWith('/storage/profile-photos/foto.jpg');
});

test('profile page shows a medium photo and enlarges the large one', function (): void {
    app(UploadImageVariants::class)->create('public', 'profile-photos/foto.jpg', UploadImageType::ProfilePhoto);
    $html = $this->withoutVite()->get(route('profile.view.self'))->assertOk()->getContent();
    $button = new Crawler($html)->filter('button[aria-label^="Profilbild von"]');
    expect($button->filter('img')->attr('src'))->toEndWith('foto-medium.webp')
        ->and($button->attr('onclick'))->toContain('foto-large.webp');
});

test('members without a photo keep their initials image', function (): void {
    $member = User::factory()->create(['name' => 'Aruula', 'profile_photo_path' => null]);
    expect($member->profilePhotoVariantUrl(ImageVariant::Small))->toBe($member->profile_photo_url)
        ->toStartWith('https://ui-avatars.com/api/');
});
