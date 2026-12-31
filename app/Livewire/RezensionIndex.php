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
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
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

    /** @var list<string> Abschnitte, deren Bände schon in der Seite stehen. */
    #[Locked]
    public array $loadedSections = [];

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
        unset($this->library);
    }

    /** Lädt die Bände eines Abschnitts, sobald er zum ersten Mal aufgeklappt wird. */
    public function loadSection(string $id): void
    {
        if (in_array($id, array_column($this->library['sections'], 'id'), true)) {
            $this->markLoaded($id);
        }
    }

    private function markLoaded(string $id): void
    {
        if (! in_array($id, $this->loadedSections, true)) {
            $this->loadedSections[] = $id;
        }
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

    /**
     * Romane der Hauptserie und alle Abschnitte in der Reihenfolge der Seite.
     *
     * @return array{novels: Collection<int, Book>, sections: list<array{id: string, title: string, books: Collection<int, Book>, open: bool}>}
     */
    #[Computed]
    public function library(): array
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

        // Die Nebenreihen stehen hinter dem Zyklus, in dessen Zeit sie erschienen sind, sonst am Ende.
        $spinOffs = [
            ['id' => 'die-abenteurer', 'title' => 'Die Abenteurer', 'books' => $abenteurer, 'after' => ['Ursprung', 'Streiter']],
            ['id' => 'mini-serie-2012', 'title' => 'Mini-Serie 2012', 'books' => $miniSeries2012, 'after' => ['Ursprung', 'Streiter']],
            ['id' => 'mission-mars', 'title' => 'Mission Mars-Heftromane', 'books' => $missionMars, 'after' => ['Mars']],
            ['id' => 'das-volk-der-tiefe', 'title' => 'Das Volk der Tiefe', 'books' => $volkDerTiefe, 'after' => ['Afra']],
        ];
        $sections = [];
        foreach ($booksByCycle as $cycle => $cycleBooks) {
            $sections[] = ['id' => Str::slug((string) $cycle), 'title' => $cycle.'-Zyklus', 'books' => $cycleBooks, 'open' => $sections === []];
            foreach ($spinOffs as $key => $spinOff) {
                if (in_array($cycle, $spinOff['after'], true)) {
                    $sections[] = $spinOff;
                    unset($spinOffs[$key]);
                }
            }
        }
        $sections = [...$sections, ...$spinOffs, ['id' => 'maddrax-hardcover', 'title' => 'Maddrax-Hardcover', 'books' => $hardcovers]];

        return [
            'novels' => $books,
            'sections' => collect($sections)
                ->filter(fn (array $section): bool => $section['books']->isNotEmpty())
                ->map(fn (array $section): array => [
                    'id' => $section['id'], 'title' => $section['title'], 'books' => $section['books'], 'open' => $section['open'] ?? false,
                ])->values()->all(),
        ];
    }

    public function render()
    {
        $user = Auth::user();
        ['novels' => $books, 'sections' => $sections] = $this->library;
        foreach ($sections as $section) {
            // Der Browser merkt sich aufgeklappte Abschnitte. Sie dürfen nach einem Filterwechsel nicht leer sein.
            if ($section['open']) {
                $this->markLoaded($section['id']);
            }
        }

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
            'sections' => $sections,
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
