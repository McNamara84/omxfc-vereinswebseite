<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BookType;
use App\Enums\UploadImageType;
use App\Models\BookOffer;
use App\Models\Fanfiction;
use App\Models\Team;
use App\Models\User;
use App\Services\Images\UploadImageVariants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUploadImages;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUploadImages::class, RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
});

test('existing uploads get their variants once', function (): void {
    $photo = UploadedFile::fake()->image('foto.jpg', 900, 600)->storeAs('profile-photos', 'foto.jpg', 'public');
    $logo = UploadedFile::fake()->image('logo.png', 1600, 1200)->storeAs('ag-logos', 'logo.png', 'public');
    $story = UploadedFile::fake()->image('bild.jpg', 1500, 1000)->storeAs('fanfiction', 'bild.jpg', 'public');
    User::factory()->create(['profile_photo_path' => $photo]);
    Team::factory()->create(['personal_team' => false, 'logo_path' => $logo]);
    Fanfiction::factory()->create(['photos' => [$story]]);
    $disk = Storage::disk('public');
    $originals = array_map($disk->get(...), [$photo, $logo, $story]);
    $this->artisan('images:create-variants')
        ->expectsTable(['Ergebnis', 'Anzahl'], [['erstellt', 3], ['vollständig', 0], ['übersprungen', 0], ['fehlgeschlagen', 0]])
        ->assertSuccessful();
    $variants = ['ag-logos/logo-medium.webp', 'fanfiction/bild-large.webp', 'fanfiction/bild-small.webp', 'profile-photos/foto-large.webp', 'profile-photos/foto-medium.webp', 'profile-photos/foto-small.webp'];
    expect($disk->allFiles())->toEqualCanonicalizing([$photo, $logo, $story, ...$variants])
        ->and(array_map($disk->get(...), [$photo, $logo, $story]))->toBe($originals);
    foreach ($variants as $variant) {
        $disk->put($variant, 'unverändert');
    }
    $this->artisan('images:create-variants')
        ->expectsTable(['Ergebnis', 'Anzahl'], [['erstellt', 0], ['vollständig', 3], ['übersprungen', 0], ['fehlgeschlagen', 0]])
        ->assertSuccessful();
    foreach ($variants as $variant) {
        expect($disk->get($variant))->toBe('unverändert');
    }
});

test('existing offer photos get variants once', function (): void {
    $path = UploadedFile::fake()->image('foto.jpg', 1000, 700)->storeAs('book-offers', 'foto.jpg', 'public');
    $user = User::factory()->create();
    foreach ([1, 2] as $number) {
        BookOffer::create(['user_id' => $user->id, 'bundle_id' => 'stapel', 'series' => BookType::MaddraxDieDunkleZukunftDerErde->value, 'book_number' => $number, 'book_title' => "Roman{$number}", 'condition' => 'Z1', 'photos' => [$path]]);
    }
    $this->artisan('images:create-variants')
        ->expectsTable(['Ergebnis', 'Anzahl'], [['erstellt', 1], ['vollständig', 0], ['übersprungen', 0], ['fehlgeschlagen', 0]])
        ->assertSuccessful();
    expect(Storage::disk('public')->allFiles())->toEqualCanonicalizing([$path, 'book-offers/foto-large.webp', 'book-offers/foto-medium.webp', 'book-offers/foto-small.webp']);
    $this->artisan('images:create-variants')
        ->expectsTable(['Ergebnis', 'Anzahl'], [['erstellt', 0], ['vollständig', 1], ['übersprungen', 0], ['fehlgeschlagen', 0]])
        ->assertSuccessful();
});

test('a broken offer photo is reported by offer number', function (): void {
    Storage::disk('public')->put('book-offers/defekt.jpg', $this->brokenJpeg());
    $offer = BookOffer::create(['user_id' => User::factory()->create()->id, 'series' => BookType::MaddraxDieDunkleZukunftDerErde->value, 'book_number' => 1, 'book_title' => 'Roman', 'condition' => 'Z1', 'photos' => ['book-offers/defekt.jpg']]);
    $this->artisan('images:create-variants')
        ->expectsOutputToContain("Tauschangebot {$offer->id}: book-offers/defekt.jpg")
        ->assertFailed();
});

test('one broken upload does not stop the others', function (): void {
    $disk = Storage::disk('public');
    $disk->put('profile-photos/defekt.jpg', $this->brokenJpeg());
    $disk->put('profile-photos/zeichnung.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
    UploadedFile::fake()->image('gut.jpg', 300, 300)->storeAs('profile-photos', 'gut.jpg', 'public');
    $broken = User::factory()->create(['name' => 'Aruula Geheim', 'profile_photo_path' => 'profile-photos/defekt.jpg']);
    foreach (['zeichnung.svg', 'fehlt.jpg', 'gut.jpg'] as $file) {
        User::factory()->create(['profile_photo_path' => "profile-photos/{$file}"]);
    }
    $this->artisan('images:create-variants')
        ->expectsOutputToContain("Profilfoto {$broken->id}: profile-photos/defekt.jpg")
        ->doesntExpectOutputToContain('Aruula')
        ->expectsTable(['Ergebnis', 'Anzahl'], [['erstellt', 1], ['vollständig', 0], ['übersprungen', 2], ['fehlgeschlagen', 1]])
        ->assertFailed();
    $disk->assertExists('profile-photos/gut-small.webp');
});

test('dry run changes nothing', function (): void {
    $photo = UploadedFile::fake()->image('foto.jpg', 900, 600)->storeAs('profile-photos', 'foto.jpg', 'public');
    User::factory()->create(['profile_photo_path' => $photo]);
    $this->artisan('images:create-variants', ['--dry-run' => true])
        ->expectsTable(['Ergebnis', 'Anzahl'], [['zu erstellen', 1], ['vollständig', 0], ['übersprungen', 0], ['fehlgeschlagen', 0]])
        ->assertSuccessful();
    expect(Storage::disk('public')->allFiles())->toBe([$photo]);
});

test('cached stories switch to the new variant', function (): void {
    $path = UploadedFile::fake()->image('bild.jpg', 1500, 1000)->storeAs('fanfiction', 'bild.jpg', 'public');
    $fanfiction = Fanfiction::factory()->create(['content' => 'Geschichte mit [bild:1] im Text.', 'photos' => [$path]]);
    expect($fanfiction->fresh()->formatted_content)->toContain('/storage/fanfiction/bild.jpg');
    $this->artisan('images:create-variants')->assertSuccessful();
    expect($fanfiction->fresh()->formatted_content)->toContain('/storage/fanfiction/bild-large.webp')
        ->not->toContain('/storage/fanfiction/bild.jpg');
});

test('stories switch to the variants even if an earlier run stopped before clearing the text', function (): void {
    $path = UploadedFile::fake()->image('bild.jpg', 1500, 1000)->storeAs('fanfiction', 'bild.jpg', 'public');
    $fanfiction = Fanfiction::factory()->create(['content' => 'Geschichte mit [bild:1] im Text.', 'photos' => [$path]]);
    expect($fanfiction->fresh()->formatted_content)->toContain('/storage/fanfiction/bild.jpg');
    app(UploadImageVariants::class)->create('public', $path, UploadImageType::Fanfiction);
    $this->artisan('images:create-variants')->assertSuccessful();
    expect($fanfiction->fresh()->formatted_content)->toContain('/storage/fanfiction/bild-large.webp');
});

test('the deployment log names the cause of a failure', function (): void {
    $photo = UploadedFile::fake()->image('foto.jpg', 300, 300)->storeAs('profile-photos', 'foto.jpg', 'public');
    User::factory()->create(['profile_photo_path' => $photo]);
    Storage::disk('public')->makeDirectory('profile-photos/foto-medium.webp');
    $this->artisan('images:create-variants')
        ->expectsOutputToContain('Bildfassung profile-photos/foto-medium.webp konnte nicht gespeichert werden.')
        ->assertFailed();
});
