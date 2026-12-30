<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ImageVariant;
use App\Enums\UploadImageType;
use App\Exceptions\UploadImageException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(UploadImageVariantsTestFixtures::class);

beforeEach(function (): void {
    Storage::fake('public');
});

test('profile photos get a large, medium and small variant', function (): void {
    $path = UploadedFile::fake()->image('foto.jpg', 2000, 1500)->storeAs('profile-photos', 'foto.jpg', 'public');
    expect($this->variants()->isComplete('public', $path, UploadImageType::ProfilePhoto))->toBeFalse();
    $this->variants()->create('public', $path, UploadImageType::ProfilePhoto);
    expect($this->storedSize('profile-photos/foto-large.webp'))->toBe([1200, 900, 'image/webp'])
        ->and($this->storedSize('profile-photos/foto-medium.webp'))->toBe([320, 320, 'image/webp'])
        ->and($this->storedSize('profile-photos/foto-small.webp'))->toBe([128, 128, 'image/webp'])
        ->and($this->variants()->isComplete('public', $path, UploadImageType::ProfilePhoto))->toBeTrue();
    Storage::disk('public')->assertExists($path);
});

test('logos and fanfiction photos get the sizes their pages show', function (): void {
    $logo = UploadedFile::fake()->image('logo.png', 1600, 1200)->storeAs('ag-logos', 'logo.png', 'public');
    $photo = UploadedFile::fake()->image('bild.jpg', 1500, 3000)->storeAs('fanfiction', 'bild.jpg', 'public');
    $this->variants()->create('public', $logo, UploadImageType::TeamLogo);
    $this->variants()->create('public', $photo, UploadImageType::Fanfiction);
    expect($this->storedSize('ag-logos/logo-medium.webp'))->toBe([640, 480, 'image/webp'])
        ->and($this->storedSize('fanfiction/bild-large.webp'))->toBe([1280, 2560, 'image/webp'])
        ->and($this->storedSize('fanfiction/bild-small.webp'))->toBe([640, 1280, 'image/webp']);
});

test('small photos are never enlarged', function (): void {
    $path = UploadedFile::fake()->image('klein.jpg', 100, 80)->storeAs('profile-photos', 'klein.jpg', 'public');
    $this->variants()->create('public', $path, UploadImageType::ProfilePhoto);
    foreach (['large', 'medium', 'small'] as $variant) {
        [$width, $height] = $this->storedSize("profile-photos/klein-{$variant}.webp");
        expect($width)->toBeLessThanOrEqual(100)
            ->and($height)->toBeLessThanOrEqual(80);
    }
});

test('rotated phone photos stand upright and lose their metadata', function (): void {
    Storage::disk('public')->put('fanfiction/handy.jpg', $this->rotatedJpeg());
    $this->variants()->create('public', 'fanfiction/handy.jpg', UploadImageType::Fanfiction);
    expect($this->storedSize('fanfiction/handy-large.webp'))->toBe([300, 400, 'image/webp']);
    $image = $this->storedImage('fanfiction/handy-large.webp');
    expect($this->pixel($image, 280, 200)['red'])->toBeGreaterThan(200)
        ->and($this->pixel($image, 20, 200)['red'])->toBeLessThan(50)
        ->and(Storage::disk('public')->get('fanfiction/handy-large.webp'))->not->toContain('Exif');
});

test('animated gifs use their first frame only', function (): void {
    Storage::disk('public')->put('profile-photos/film.gif', $this->animatedGif());
    $this->variants()->create('public', 'profile-photos/film.gif', UploadImageType::ProfilePhoto);
    $color = $this->pixel($this->storedImage('profile-photos/film-small.webp'), 64, 64);
    expect($color['red'])->toBeGreaterThan(200)
        ->and($color['green'])->toBeLessThan(50)
        ->and($color['blue'])->toBeLessThan(50);
});

test('transparent logos stay transparent', function (): void {
    Storage::disk('public')->put('ag-logos/frei.png', $this->transparentPng());
    $this->variants()->create('public', 'ag-logos/frei.png', UploadImageType::TeamLogo);
    $image = $this->storedImage('ag-logos/frei-medium.webp');
    expect($this->pixel($image, 5, 5)['alpha'])->toBe(127)
        ->and($this->pixel($image, 400, 240)['alpha'])->toBe(0);
});

test('unusable images are rejected without leftovers', function (string $fixture, string $message): void {
    Storage::disk('public')->put('fanfiction/defekt.jpg', $this->{$fixture}());
    expect(fn () => $this->variants()->create('public', 'fanfiction/defekt.jpg', UploadImageType::Fanfiction))
        ->toThrow(UploadImageException::class, $message)
        ->and(Storage::disk('public')->allFiles('fanfiction'))->toBe(['fanfiction/defekt.jpg']);
})->with([
    'damaged file' => ['brokenJpeg', 'konnte nicht verarbeitet werden'],
    'more than 40 megapixels' => ['oversizedPng', 'höchstens 40 Megapixel'],
]);

test('a failed write is logged with its cause and leaves no variant behind', function (): void {
    Exceptions::fake();
    $path = UploadedFile::fake()->image('foto.jpg', 300, 300)->storeAs('profile-photos', 'foto.jpg', 'public');
    // Ein Verzeichnis unter dem Namen der zweiten Fassung lässt deren Speichern scheitern.
    Storage::disk('public')->makeDirectory('profile-photos/foto-medium.webp');
    expect(fn () => $this->variants()->create('public', $path, UploadImageType::ProfilePhoto))
        ->toThrow(UploadImageException::class, 'konnte nicht verarbeitet werden')
        ->and(Storage::disk('public')->allFiles())->toBe([$path]);
    Exceptions::assertReported(
        fn (RuntimeException $exception): bool => str_contains($exception->getMessage(), 'foto-medium.webp konnte nicht gespeichert werden'),
    );
});

test('an image over the pixel limit is no server problem and stays out of the log', function (): void {
    Exceptions::fake();
    Storage::disk('public')->put('fanfiction/riesig.png', $this->oversizedPng());
    expect(fn () => $this->variants()->create('public', 'fanfiction/riesig.png', UploadImageType::Fanfiction))
        ->toThrow(UploadImageException::class);
    Exceptions::assertNothingReported();
});

test('the largest allowed transparent png fits into the memory limit', function (): void {
    Storage::disk('public')->put('ag-logos/riesig.png', $this->transparentPngOfSize(6300, 6300));
    $process = new Process(
        [PHP_BINARY, '-d', 'memory_limit=128M', base_path('tests/Support/UploadImageVariantsWorker.php'), Storage::disk('public')->path(''), 'ag-logos/riesig.png'],
        base_path(),
    );
    $process->setTimeout(60)->run();
    expect($process->getExitCode())->toBe(0, $process->getOutput().$process->getErrorOutput())
        ->and($this->storedSize('ag-logos/riesig-medium.webp'))->toBe([480, 480, 'image/webp']);
});

test('a missing original is reported as unusable', function (): void {
    expect(fn () => $this->variants()->create('public', 'fanfiction/fehlt.jpg', UploadImageType::Fanfiction))
        ->toThrow(UploadImageException::class);
});

test('pages get the variant or, while it is missing, the original', function (): void {
    $path = UploadedFile::fake()->image('foto.jpg', 300, 300)->storeAs('profile-photos', 'foto.jpg', 'public');
    expect($this->variants()->resolve('public', $path, ImageVariant::Small))->toBe('profile-photos/foto.jpg');
    $this->variants()->create('public', $path, UploadImageType::ProfilePhoto);
    expect($this->variants()->resolve('public', $path, ImageVariant::Small))->toBe('profile-photos/foto-small.webp');
});

test('deleting an upload removes the original and every variant', function (): void {
    $path = UploadedFile::fake()->image('foto.jpg', 300, 300)->storeAs('profile-photos', 'foto.jpg', 'public');
    $other = UploadedFile::fake()->image('anderes.jpg', 300, 300)->storeAs('profile-photos', 'anderes.jpg', 'public');
    $this->variants()->create('public', $path, UploadImageType::ProfilePhoto);
    $this->variants()->delete('public', $path, UploadImageType::ProfilePhoto);
    expect(Storage::disk('public')->allFiles())->toBe([$other]);
});
