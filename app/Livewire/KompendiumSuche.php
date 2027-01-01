<?php

namespace App\Livewire;

use App\Models\KompendiumRoman;
use App\Services\KompendiumSearchAnalyticsService;
use App\Services\KompendiumSearchRunner;
use App\Services\KompendiumSearchService;
use App\Services\KompendiumSearchSorter;
use App\Services\KompendiumService;
use App\Services\RewardService;
use Livewire\Attributes\Computed;
use Livewire\Component;

class KompendiumSuche extends Component
{
    public string $query = '';

    public array $selectedSerien = [];

    public string $sort = KompendiumSearchSorter::SORT_RELEVANCE;

    public string $direction = KompendiumSearchSorter::DIRECTION_DESC;

    public array $results = [];

    public int $page = 1;

    public int $lastPage = 1;

    public array $serienCounts = [];

    public bool $isPhraseSearch = false;

    public array $searchInfo = [];

    public ?string $error = null;

    public bool $hasSearched = false;

    public bool $candidatesTruncated = false;

    public int $scannedCandidates = 0;

    public function mount(): void
    {
        $this->selectedSerien = array_keys($this->verfuegbareSerien);
    }

    #[Computed(cache: true, seconds: 3600)]
    public function verfuegbareSerien(): array
    {
        return KompendiumRoman::indexiert()
            ->select('serie')
            ->distinct()
            ->pluck('serie')
            ->mapWithKeys(fn ($key) => [$key => KompendiumService::SERIEN[$key] ?? $key])
            ->toArray();
    }

    public function performSearch(): void
    {
        $query = trim($this->query);

        if (mb_strlen($query) < 2) {
            return;
        }

        if (mb_strlen($query) > KompendiumSearchService::MAX_QUERY_LENGTH) {
            $this->page = 1;
            $this->results = [];
            $this->hasSearched = true;
            $this->error = 'Bitte gib maximal '.KompendiumSearchService::MAX_QUERY_LENGTH.' Zeichen ein.';

            return;
        }

        $this->page = 1;
        $this->results = [];
        $this->hasSearched = true;
        $this->error = null;
        $this->executeSearch('search_submit');
    }

    public function loadMore(): void
    {
        if ($this->page >= $this->lastPage) {
            return;
        }

        $this->page++;
        $this->executeSearch();
    }

    public function updatedSelectedSerien(): void
    {
        if (empty($this->selectedSerien)) {
            $this->selectedSerien = array_keys($this->verfuegbareSerien);

            return;
        }

        $query = trim($this->query);

        if ($this->hasSearched && mb_strlen($query) >= 2 && mb_strlen($query) <= KompendiumSearchService::MAX_QUERY_LENGTH) {
            $this->page = 1;
            $this->results = [];
            $this->executeSearch('filter_change');
        }
    }

    public function updatedSort(): void
    {
        $sorter = app(KompendiumSearchSorter::class);
        $this->sort = $sorter->normalizeSort($this->sort);
        $this->direction = $sorter->defaultDirectionForSort($this->sort);
        $this->refreshSearchIfReady();
    }

    public function updatedDirection(): void
    {
        $sorter = app(KompendiumSearchSorter::class);
        $this->sort = $sorter->normalizeSort($this->sort);
        $this->direction = $sorter->normalizeDirection($this->direction, $this->sort);
        $this->refreshSearchIfReady();
    }

    private function refreshSearchIfReady(): void
    {
        $query = trim($this->query);

        if ($this->hasSearched && mb_strlen($query) >= 2 && mb_strlen($query) <= KompendiumSearchService::MAX_QUERY_LENGTH) {
            $this->page = 1;
            $this->results = [];
            $this->executeSearch('sort_change');
        }
    }

    private function executeSearch(?string $source = null): void
    {
        $searchMode = 'lexical';
        $searchDurationMs = null;
        $status = 'ok';
        $total = 0;

        try {
            $this->error = null;
            $this->candidatesTruncated = false;
            $this->scannedCandidates = 0;
            $sorter = app(KompendiumSearchSorter::class);
            $this->sort = $sorter->normalizeSort($this->sort);
            $this->direction = $sorter->normalizeDirection($this->direction, $this->sort);

            $searchRunner = app(KompendiumSearchRunner::class);
            $query = $searchRunner->prepare($this->query);

            if (! $query->hasPositiveOperands) {
                $this->results = [];
                $this->lastPage = 1;
                $this->error = 'Bitte gib mindestens einen positiven Suchbegriff ein.';
                $this->isPhraseSearch = $query->isPhraseSearch();
                $this->searchInfo = $query->info();
                $status = 'no_positive_operands';

                return;
            }

            // Schon vor dem Aufruf merken, damit die Statistik auch Fehler dem richtigen Modus zuordnet.
            $searchMode = $query->searchMode;
            $result = $searchRunner->run($query, $this->selectedSerien, $this->sort, $this->direction, $this->page);
            $searchMode = $result->searchMode;
            $searchDurationMs = $result->durationMs;
            $total = $result->total;

            $this->results = array_merge($this->results, $result->hits);
            $this->lastPage = $result->lastPage;
            $this->serienCounts = $result->serienCounts;
            $this->candidatesTruncated = $result->candidatesTruncated;
            $this->scannedCandidates = $result->scannedCandidates;
            $this->isPhraseSearch = $query->isPhraseSearch();
            $this->searchInfo = $query->info();
        } catch (\Throwable $e) {
            $status = 'error';
            $this->error = 'Bei der Suche ist ein Fehler aufgetreten. Bitte versuche es erneut.';
            $this->lastPage = $this->page;
            report($e);
        } finally {
            // Loading another result page has no source and counts no new search.
            $user = auth()->user();
            if ($source !== null && $user && ($user->isMemberOfTeam('AG Maddraxikon') || app(RewardService::class)->hasUnlockedReward($user, 'kompendium'))) {
                app(KompendiumSearchAnalyticsService::class)->record($source, $total, $status, $searchMode, $searchDurationMs);
            }
        }
    }

    public function render()
    {
        return view('livewire.kompendium-suche');
    }
}
