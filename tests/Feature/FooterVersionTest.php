<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\ReleaseNotes;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

test('footer and member sidebar show the newest changelog version', function (): void {
    $version = ReleaseNotes::currentVersion(public_path('changelog.json'));
    expect($version)->not->toBe('0.0.0')->and(config('app.version'))->toBe($version);

    $public = $this->withoutVite()->get('/')->assertOk();
    $this->actingMember();
    $member = $this->get('/dashboard')->assertOk()->assertSeeText("OMXFC · Version {$version}");

    foreach (['.mx-footer' => $public, '.mx-sidebar-footer' => $member] as $area => $response) {
        $links = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR)
            ->querySelectorAll($area.' a[href="'.route('changelog').'"]');
        expect($links->length)->toBe(1)
            ->and(trim($links->item(0)->textContent))->toBe("Version {$version}")
            ->and($links->item(0)->getAttribute('aria-label'))->toBe("Version {$version} – Changelog");
    }
});

test('the version follows the publication date and survives missing or broken files', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'changelog');
    try {
        file_put_contents($path, json_encode([
            ['version' => '1.22.0', 'pub_date' => '2026-12-24', 'notes' => []],
            ['version' => '1.23.0', 'pub_date' => '2027-01-05', 'notes' => []],
        ]));
        expect(ReleaseNotes::currentVersion($path))->toBe('1.23.0')
            ->and(array_column(ReleaseNotes::read($path), 'version'))->toBe(['1.23.0', '1.22.0']);

        foreach (['{kaputt', '"Text"', '[]', '[{"notes": []}]'] as $content) {
            file_put_contents($path, $content);
            expect(ReleaseNotes::currentVersion($path))->toBe('0.0.0');
        }
    } finally {
        unlink($path);
    }
    expect(ReleaseNotes::currentVersion($path))->toBe('0.0.0')->and(ReleaseNotes::read($path))->toBe([]);
});
