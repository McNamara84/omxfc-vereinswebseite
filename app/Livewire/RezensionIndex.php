<?php

namespace App\Livewire;

use App\Enums\BookType;
use App\Enums\Role;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\User;
use App\Services\CoverRatings\CoverRatingAccessService;
use App\Services\MaddraxDataService;
use App\Services\MembersTeamProvider;
use App\Services\ReviewBaxxService;
use App\Services\UserRoleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class RezensionIndex extends Component
{
    #[Url]
    public ?int $roman_number = null;

    #[Url]
    public string $title_filter = '';

    #[Url]
    public string $author = '';

    #[Url]
    public string $review_status = '';

    public function mount(): void
    {
        try {
            $role = app(UserRoleService::class)->getRole(Auth::user(), app(MembersTeamProvider::class)->getMembersTeamOrAbort());
        } catch (ModelNotFoundException) {
            abort(403);
        }

        if (! $role || ! in_array($role, [Role::Mitglied, Role::Ehrenmitglied, Role::Kassenwart, Role::Vorstand, Role::Admin], true)) {
            abort(403);
        }
    }

    public function resetFilters(): void
    {
        $this->roman_number = null;
        $this->title_filter = '';
        $this->author = '';
        $this->review_status = '';
    }

    #[Computed]
    public function filtersApplied(): bool
    {
        return $this->roman_number || $this->title_filter !== '' || $this->author !== '' || $this->review_status !== '';
    }

    #[Computed]
    public function reviewRewardConfiguration(): array
    {
        return app(ReviewBaxxService::class)->getMemberConfiguration();
    }

    protected function applyFilters(Builder $query): Builder
    {
        if ($this->roman_number) {
            $query->where('roman_number', $this->roman_number);
        }

        if ($this->title_filter !== '') {
            $query->where('title', 'like', '%'.$this->title_filter.'%');
        }

        if ($this->author !== '') {
            $query->where('author', 'like', '%'.$this->author.'%');
        }

        if ($this->review_status === 'with') {
            $query->whereHas('reviews');
        } elseif ($this->review_status === 'without') {
            $query->doesntHave('reviews');
        }

        return $query;
    }

    protected function prepareBookQuery(
        Builder $query,
        User $user,
        int $teamId,
        string $direction = 'asc'
    ): Collection {
        return $query->withCount('reviews')
            ->withExists(['reviews as has_review' => function ($query) use ($user, $teamId) {
                $query->where('team_id', $teamId)
                    ->where('user_id', $user->id);
            }])
            ->orderBy('roman_number', $direction)
            ->get();
    }

    public function render()
    {
        $user = Auth::user();
        $teamId = app(MembersTeamProvider::class)->getMembersTeamOrAbort()->id;
        $maddraxDataService = app(MaddraxDataService::class);

        $novelsQuery = $this->applyFilters(Book::query()->where('type', BookType::MaddraxDieDunkleZukunftDerErde));
        $hardcoversQuery = $this->applyFilters(Book::query()->where('type', BookType::MaddraxHardcover));
        $missionMarsQuery = $this->applyFilters(Book::query()->where('type', BookType::MissionMars));
        $miniSeries2012Query = $this->applyFilters(Book::query()->where('type', BookType::ZweiTausendZwölfDasJahrDerApokalypse));
        $volkDerTiefeQuery = $this->applyFilters(Book::query()->where('type', BookType::DasVolkDerTiefe));
        $abenteurerQuery = $this->applyFilters(Book::query()->where('type', BookType::DieAbenteurer));

        $books = $this->prepareBookQuery($novelsQuery, $user, $teamId);
        $hardcovers = $this->prepareBookQuery($hardcoversQuery, $user, $teamId, 'desc');
        $missionMars = $this->prepareBookQuery($missionMarsQuery, $user, $teamId, 'desc');
        $miniSeries2012 = $this->prepareBookQuery($miniSeries2012Query, $user, $teamId, 'desc');
        $volkDerTiefe = $this->prepareBookQuery($volkDerTiefeQuery, $user, $teamId, 'desc');
        $abenteurer = $this->prepareBookQuery($abenteurerQuery, $user, $teamId, 'desc');

        $cycleMap = $maddraxDataService->getCycleMap();
        $missingCycleNumbers = [];
        $books->each(function ($book) use ($cycleMap, &$missingCycleNumbers) {
            $persistedCycle = is_string($book->cycle) ? trim($book->cycle) : '';
            $legacyCycle = is_string($cycleMap[$book->roman_number] ?? null)
                ? trim($cycleMap[$book->roman_number])
                : '';
            $book->cycle = $persistedCycle !== ''
                ? $persistedCycle
                : ($legacyCycle !== '' ? $legacyCycle : 'Datenfehler');

            if ($book->cycle === 'Datenfehler') {
                $missingCycleNumbers[] = $book->roman_number;
            }
        });

        if ($missingCycleNumbers !== []) {
            Log::error('Hauptserienromane ohne Zykluszuordnung in der Datenbank.', [
                'roman_numbers' => $missingCycleNumbers,
                'count' => count($missingCycleNumbers),
            ]);
        }

        $booksByCycle = $books->groupBy('cycle')
            ->sortByDesc(fn (Collection $cycleBooks, string $cycle): int => $cycle === 'Datenfehler'
                ? -1
                : (int) $cycleBooks->max('roman_number'))
            ->map(fn (Collection $cycleBooks): Collection => $cycleBooks->sortByDesc('roman_number'));

        // Die Cover-Suche hat eigene Rechte. Das Regal verwendet nur freigegebene Bewertungsbilder.
        $shelf = collect();
        $canRateCovers = config('cover-ratings.enabled') && app(CoverRatingAccessService::class)->hasMemberRole($user);
        if ($canRateCovers) {
            $candidates = $books->sortByDesc('roman_number')->take(24);
            $covers = BookCover::query()->whereIn('book_id', $candidates->pluck('id'))->get()->keyBy('book_id');
            $shelf = $candidates->filter(fn (Book $book): bool => $covers->get($book->id)?->isReady() === true)
                ->take(3)->map(fn (Book $book): array => ['book' => $book, 'cover' => $covers->get($book->id)]);
        }

        return view('livewire.rezension-index', [
            'shelf' => $shelf,
            'canRateCovers' => $canRateCovers,
            'booksByCycle' => $booksByCycle,
            'hardcovers' => $hardcovers,
            'missionMars' => $missionMars,
            'miniSeries2012' => $miniSeries2012,
            'volkDerTiefe' => $volkDerTiefe,
            'abenteurer' => $abenteurer,
        ])->layout('layouts.member', [
            'title' => 'Rezensionen – Offizieller MADDRAX Fanclub e. V.',
            'description' => 'Alle Vereinsrezensionen zu den Maddrax-Romanen im Überblick.',
        ]);
    }

    public function placeholder()
    {
        return view('components.skeleton-table', ['columns' => 4, 'rows' => 10]);
    }
}
