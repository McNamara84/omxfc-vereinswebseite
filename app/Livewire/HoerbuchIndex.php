<?php

namespace App\Livewire;

use App\Enums\AudiobookEpisodeStatus;
use App\Models\AudiobookEpisode;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

class HoerbuchIndex extends Component
{
    #[Computed]
    public function episodes()
    {
        return AudiobookEpisode::with(['roles:id,episode_id,name,user_id,speaker_name'])
            ->get()
            ->sortBy(fn ($episode) => $episode->planned_release_date_parsed ?? Carbon::create(9999, 12, 31))
            ->values();
    }

    #[Computed]
    public function statuses(): array
    {
        return AudiobookEpisodeStatus::values();
    }

    #[Computed]
    public function years()
    {
        return $this->episodes->pluck('release_year')->filter()->unique()->sort()->values();
    }

    #[Computed]
    public function roleNames()
    {
        return $this->episodes
            ->flatMap->roles
            ->pluck('name')
            ->filter()
            ->unique()
            ->sort()
            ->values();
    }

    #[Computed]
    public function totalUnfilledRoles(): int
    {
        return $this->episodes
            ->reject->isReleased()
            ->flatMap->roles
            ->map(fn ($role) => [
                'normalized' => Str::lower(trim((string) $role->name)),
                'hasName' => trim((string) $role->name) !== '',
                'isAssigned' => filled($role->user_id) || filled($role->speaker_name),
            ])
            ->filter(fn ($role) => $role['hasName'] && ! $role['isAssigned'])
            ->unique('normalized')
            ->count();
    }

    #[Computed]
    public function episodesWithUnassignedRoles(): int
    {
        return $this->episodes
            ->filter(fn ($episode) => ! $episode->isReleased() && $episode->hasOpenRoles())
            ->count();
    }

    #[Computed]
    public function nextEpisode()
    {
        return $this->episodes
            ->filter(fn ($episode) => ! $episode->isReleased() && $episode->planned_release_end?->gte(today()))
            // A bare year is only a rough plan and comes last. A month counts until its last day,
            // so that a day within this month comes first.
            ->sortBy(fn ($episode) => [
                $episode->hasYearOnlyReleaseDate(),
                $episode->planned_release_end->getTimestamp(),
                ! $episode->hasExactReleaseDate(),
            ])
            ->first();
    }

    #[Computed]
    public function daysUntilNextEvt(): ?int
    {
        if (! $this->nextEpisode?->hasExactReleaseDate()) {
            return null;
        }

        return (int) today()->diffInDays($this->nextEpisode->planned_release_date_parsed);
    }

    public function placeholder()
    {
        return view('components.skeleton-table', ['columns' => 5, 'rows' => 8]);
    }

    public function render()
    {
        return view('livewire.hoerbuch-index')
            ->layout(auth()->user()?->can('access-dashboard') ? 'layouts.member' : 'layouts.app', ['title' => 'Hörbuchfolgen']);
    }
}
