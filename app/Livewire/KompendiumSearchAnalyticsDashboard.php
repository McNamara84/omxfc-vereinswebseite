<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Services\KompendiumSearchAnalyticsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.member')]
#[Title('Kompendium-Suchstatistik')]
class KompendiumSearchAnalyticsDashboard extends Component
{
    public string $from = '';

    public string $to = '';

    public string $source = '';

    public string $outcome = '';

    public function mount(): void
    {
        $this->resetFilters();
    }

    public function resetFilters(): void
    {
        $this->from = today()->subDays(29)->toDateString();
        $this->to = today()->toDateString();
        $this->source = '';
        $this->outcome = '';
    }

    public function resetCounters(KompendiumSearchAnalyticsService $analytics): void
    {
        $analytics->resetAll();
        session()->flash('success', 'Die Suchstatistik wurde zurückgesetzt.');
    }

    public function render()
    {
        return view('livewire.kompendium-search-analytics-dashboard', [
            'report' => app(KompendiumSearchAnalyticsService::class)->report($this->from, $this->to, $this->source, $this->outcome),
            'sources' => KompendiumSearchAnalyticsService::SOURCES,
            'outcomes' => KompendiumSearchAnalyticsService::OUTCOMES,
        ]);
    }
}
