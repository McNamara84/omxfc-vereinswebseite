<?php

namespace Database\Seeders;

use App\Models\Reward;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RewardSeeder extends Seeder
{
    /**
     * Migrate rewards from config/rewards.php into the rewards table.
     * Automatically derives category from the reward title.
     * Safe to run multiple times (upserts by slug).
     */
    public function run(): void
    {
        $rewards = config('rewards.legacy', []);

        foreach ($rewards as $sortOrder => $reward) {
            $title = $reward['title'];
            $slug = $reward['slug'] ?? Str::slug($title);
            // Die Migration verwaltet das Kartenangebot. Adminänderungen beim Seeden bewahren.
            if ($slug === 'maddraxiversum' && Reward::where('slug', $slug)->exists()) {
                continue;
            }
            $category = $this->deriveCategory($title);

            // Statistik- und Kompendium-Legacy-Rewards werden per Migration mit
            // neuen Slugs verwaltet – Legacy-Slugs daher inaktiv anlegen.
            $isActive = ! in_array($category, ['Statistiken', 'Kompendium'], true);

            Reward::updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => $title,
                    'description' => $reward['description'],
                    'category' => $category,
                    'cost_baxx' => $reward['points'],
                    'is_active' => $isActive,
                    'sort_order' => $sortOrder,
                ]
            );
        }
    }

    /**
     * Derive the category from the reward title prefix.
     */
    private function deriveCategory(string $title): string
    {
        return match (true) {
            str_starts_with($title, 'Statistik') => 'Statistiken',
            str_starts_with($title, 'Downloads') => 'Downloads',
            str_starts_with($title, 'Karte der Erde') => 'Maddraxiversum',
            str_starts_with($title, 'Kompendium') => 'Kompendium',
            str_starts_with($title, 'Mitgliederkarte') => 'Allgemein',
            default => 'Allgemein',
        };
    }
}
