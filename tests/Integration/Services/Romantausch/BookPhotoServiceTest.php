<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Romantausch;

use App\Enums\BookType;
use App\Exceptions\UploadImageException;
use App\Models\BookOffer;
use App\Models\User;
use App\Services\Romantausch\BookPhotoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(BookPhotoServiceTestFixtures::class);

beforeEach(function (): void {
    $this->service = app(BookPhotoService::class);
});

test('second upload failure cleans up the first file', function (): void {
    Storage::fake('public');
    $image = UploadedFile::fake()->image('second.jpg');
    $failed = new class($image->getPathname(), 'second.jpg', null, null, true) extends UploadedFile
    {
        public function storeAs($path, $name = null, $options = [])
        {
            throw new RuntimeException('disk unavailable');
        }
    };
    try {
        $this->service->uploadPhotos([UploadedFile::fake()->image('first.jpg'), $failed]);
        $this->fail('The failed upload must not succeed.');
    } catch (RuntimeException $error) {
        expect($error->getMessage())->toBe('Foto-Upload fehlgeschlagen.')
            ->and(Storage::disk('public')->allFiles('book-offers'))->toBe([]);
    }
});

test('a missing or corrupted image stops the upload and names the file', function (bool $missing): void {
    Storage::fake('public');
    $file = $missing ? UploadedFile::fake()->image('broken.jpg') : UploadedFile::fake()->create('broken.jpg', 1, 'image/jpeg');
    if ($missing) {
        unlink($file->getRealPath());
    }
    expect(fn () => $this->service->uploadPhotos([null, UploadedFile::fake()->image('gut.jpg'), $file]))
        ->toThrow(UploadImageException::class, '„broken.jpg“: Das Bild konnte nicht verarbeitet werden.')
        ->and(Storage::disk('public')->allFiles('book-offers'))->toBe([]);
})->with(['fehlt' => [true], 'defekt' => [false]]);

test('upload photos stores files', function (): void {
    Storage::fake('public');
    $files = [UploadedFile::fake()->image('test1.jpg'), UploadedFile::fake()->image('test2.png')];
    $paths = $this->service->uploadPhotos($files);
    expect($paths)->toHaveCount(2);
    foreach ($paths as $path) {
        Storage::disk('public')->assertExists($path);
        expect($path)->toStartWith(BookPhotoService::STORAGE_PATH.'/');
    }
});

test('upload photos rejects invalid extensions', function (): void {
    Storage::fake('public');
    $files = [UploadedFile::fake()->create('test.txt', 10, 'text/plain')];
    $paths = $this->service->uploadPhotos($files);
    // Ungültige Dateien werden übersprungen
    expect($paths)->toHaveCount(0);
});

test('upload photos accepts valid extensions', function (): void {
    Storage::fake('public');
    foreach (BookPhotoService::ALLOWED_EXTENSIONS as $ext) {
        $files = [UploadedFile::fake()->image("test.{$ext}")];
        $paths = $this->service->uploadPhotos($files);
        expect($paths)->toHaveCount(1);
        Storage::disk('public')->assertExists($paths[0]);
    }
});

test('delete photo removes file', function (): void {
    Storage::fake('public');
    $file = UploadedFile::fake()->image('test.jpg');
    $paths = $this->service->uploadPhotos([$file]);
    $path = $paths[0];
    Storage::disk('public')->assertExists($path);
    $this->service->deletePhoto($path);
    Storage::disk('public')->assertMissing($path);
});

test('delete photos removes multiple files', function (): void {
    Storage::fake('public');
    $files = [UploadedFile::fake()->image('test1.jpg'), UploadedFile::fake()->image('test2.jpg')];
    $paths = $this->service->uploadPhotos($files);
    foreach ($paths as $path) {
        Storage::disk('public')->assertExists($path);
    }
    $this->service->deletePhotos($paths);
    foreach ($paths as $path) {
        Storage::disk('public')->assertMissing($path);
    }
});

test('uploaded offer photos get all variants', function (): void {
    $disk = Storage::fake('public');
    [$path] = $this->service->uploadPhotos([UploadedFile::fake()->image('handyfoto.jpg', 3213, 2400)]);
    $base = substr($path, 0, -4);
    expect($disk->allFiles('book-offers'))->toEqualCanonicalizing([$path, "{$base}-large.webp", "{$base}-medium.webp", "{$base}-small.webp"]);
    $size = fn (string $variant): array => array_slice((array) getimagesizefromstring((string) $disk->get("{$base}-{$variant}.webp")), 0, 2);
    expect($size('large'))->toBe([1600, 1195])
        ->and($size('medium')[0])->toBe(800)
        ->and($size('small'))->toBe([320, 320])
        ->and($disk->size("{$base}-small.webp"))->toBeLessThan(51_200);
});

test('a detailed photo keeps its preview below 50 KB', function (): void {
    $disk = Storage::fake('public');
    $image = imagecreatetruecolor(1200, 900);
    mt_srand(973);
    // Grobes Farbmuster statt einfarbiger Fläche, damit die Dateigröße etwas aussagt.
    for ($x = 0; $x < 1200; $x += 12) {
        for ($y = 0; $y < 900; $y += 12) {
            imagefilledrectangle($image, $x, $y, $x + 11, $y + 11, mt_rand(0, 0xFFFFFF));
        }
    }
    $file = tempnam(sys_get_temp_dir(), 'foto');
    imagejpeg($image, $file, 90);
    [$path] = $this->service->uploadPhotos([new UploadedFile($file, 'muster.jpg', 'image/jpeg', null, true)]);
    @unlink($file);
    expect($disk->size(substr($path, 0, -4).'-small.webp'))->toBeLessThan(51_200);
});

test('deleting a photo removes its variants', function (): void {
    $disk = Storage::fake('public');
    [$path] = $this->service->uploadPhotos([UploadedFile::fake()->image('foto.jpg', 900, 600)]);
    expect($disk->allFiles('book-offers'))->toHaveCount(4);
    $this->service->deletePhoto($path);
    expect($disk->allFiles('book-offers'))->toBe([]);
});

test('variants stay while another offer of the bundle uses the photo', function (): void {
    $disk = Storage::fake('public');
    [$path] = $this->service->uploadPhotos([UploadedFile::fake()->image('foto.jpg', 900, 600)]);
    $user = User::factory()->create();
    $offers = array_map(fn (int $number): BookOffer => BookOffer::create([
        'user_id' => $user->id,
        'bundle_id' => 'stapel',
        'series' => BookType::MaddraxDieDunkleZukunftDerErde->value,
        'book_number' => $number,
        'book_title' => "Roman{$number}",
        'condition' => 'Z1',
        'photos' => [$path],
    ]), [1, 2]);
    $delete = fn (BookOffer $offer) => DB::transaction(function () use ($offer, $path): void {
        $offer->delete();
        $this->service->removeUnreferencedAfterCommit([$path]);
    });
    $delete($offers[0]);
    expect($disk->allFiles('book-offers'))->toHaveCount(4);
    $delete($offers[1]);
    expect($disk->allFiles('book-offers'))->toBe([]);
});

test('constants have expected values', function (): void {
    expect(BookPhotoService::MAX_PHOTOS)->toEqual(3)
        ->and(BookPhotoService::MAX_FILE_SIZE_KB)->toEqual(2048)
        ->and(BookPhotoService::STORAGE_PATH)->toEqual('book-offers')
        ->and(BookPhotoService::ALLOWED_EXTENSIONS)->toContain('jpg')
        ->toContain('png')
        ->toContain('webp');
});
