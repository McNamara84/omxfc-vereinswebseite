<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesUploadImages;

trait FanfictionAdminControllerTestFixtures
{
    use CreatesUploadImages;
    use RefreshDatabase;

    private Team $memberTeam;

    private User $vorstand;

    private User $member;

    /** @return array{title: string, content: string, authorType: string, authorName: string, status: string} */
    private function fanfictionForm(array $overrides = []): array
    {
        return array_merge(['title' => 'Bildergeschichte', 'content' => 'Eine Geschichte mit Bildern.', 'authorType' => 'external', 'authorName' => 'Autor', 'status' => 'draft'], $overrides);
    }

    private function brokenPhoto(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('defekt.jpg', $this->brokenJpeg());
    }

    /** @return list<string> Original und beide Fassungen */
    private function filesOfPhoto(string $path): array
    {
        $base = Str::beforeLast($path, '.');

        return [$path, "{$base}-large.webp", "{$base}-small.webp"];
    }
}
