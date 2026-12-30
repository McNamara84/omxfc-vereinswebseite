<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UploadImageType;
use App\Models\Fanfiction;
use App\Models\Reward;
use App\Models\Team;
use App\Models\User;
use App\Services\Images\UploadImageVariants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait FanfictionControllerTestFixtures
{
    use RefreshDatabase;

    private Team $memberTeam;

    private User $member;

    private User $anwaerter;

    // ── Hilfsmethoden ─────────────────────────────────────────
    private function createRewardForFanfiction(Fanfiction $fanfiction, int $costBaxx = 5): Reward
    {
        $reward = Reward::create(['title' => $fanfiction->title, 'slug' => 'fanfiction-'.Str::slug($fanfiction->title).'-'.$fanfiction->id, 'description' => Str::limit($fanfiction->content ?? '', 200), 'category' => 'Fanfiction', 'cost_baxx' => $costBaxx, 'is_active' => true, 'sort_order' => 0]);
        $fanfiction->update(['reward_id' => $reward->id]);

        return $reward;
    }

    /** Erstes Bild steht im Text, das zweite erscheint als Kachel. */
    private function fanfictionWithPhotos(): Fanfiction
    {
        Storage::fake('public');
        $photos = [];
        foreach (['erstes', 'zweites'] as $name) {
            $photos[] = $path = UploadedFile::fake()->image("{$name}.jpg", 1500, 1000)->storeAs('fanfiction', "{$name}.jpg", 'public');
            app(UploadImageVariants::class)->create('public', $path, UploadImageType::Fanfiction);
        }

        return Fanfiction::factory()->published()->create(['team_id' => $this->memberTeam->id, 'created_by' => $this->member->id, 'title' => 'Bildergeschichte', 'content' => 'Geschichte mit [bild:1] im Text.', 'photos' => $photos]);
    }
}
