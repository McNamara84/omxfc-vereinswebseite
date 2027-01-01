<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Data\Kompendium\KompendiumSearchQuery;
use App\Data\Kompendium\KompendiumSearchResult;
use App\Services\KompendiumSearchRunner;
use App\Services\KompendiumSearchService;
use App\Services\KompendiumSearchSorter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(KompendiumSearchRunnerTestFixtures::class);

covers(KompendiumSearchRunner::class, KompendiumSearchQuery::class, KompendiumSearchResult::class);

test('prepare normalizes the input and describes the query', function (): void {
    $query = app(KompendiumSearchRunner::class)->prepare('  "Matthew Drax" ABENTEUER NOT Aruula ');

    expect($query->hasPositiveOperands)->toBeTrue()
        ->and($query->isPhraseSearch())->toBeTrue()
        ->and($query->searchMode)->toBe('lexical')
        ->and($query->info())->toBe([
            'phrases' => ['matthew drax'],
            'terms' => ['abenteuer'],
            'excludedPhrases' => [],
            'excludedTerms' => ['aruula'],
            'usesOrOperator' => false,
            'usesNotOperator' => true,
        ]);
});

test('prepare recognizes a query without positive operands', function (): void {
    $query = app(KompendiumSearchRunner::class)->prepare('NOT Aruula');

    expect($query->hasPositiveOperands)->toBeFalse()
        ->and($query->info()['excludedTerms'])->toBe(['aruula']);
});

test('prepare announces the hybrid mode before the engine is called', function (): void {
    config(['kompendium.search.mode' => 'hybrid', 'kompendium.search.index_variant' => 'hybrid', 'scout.driver' => 'typesense']);
    $runner = app(KompendiumSearchRunner::class);

    expect($runner->prepare('Aruula')->searchMode)->toBe('hybrid')
        ->and($runner->prepare('"Aruula"')->searchMode)->toBe('lexical');
});

test('a simple query in hybrid mode uses the hybrid engine call', function (): void {
    config(['kompendium.search.mode' => 'hybrid', 'kompendium.search.index_variant' => 'hybrid', 'scout.driver' => 'typesense']);
    Storage::fake('private');
    Storage::disk('private')->put('romane/maddrax/001 - Eins.txt', 'Aruula.');
    $this->partialMock(KompendiumSearchService::class, function (MockInterface $mock): void {
        $mock->shouldReceive('searchWithContext')->once()->andReturn(['paths' => ['romane/maddrax/001 - Eins.txt'], 'mode' => 'hybrid', 'duration_ms' => 1200]);
        $mock->shouldNotReceive('search');
    });

    $result = $this->runSearch('Aruula');

    expect($result->total)->toBe(1)
        ->and($result->searchMode)->toBe('hybrid')
        ->and($result->durationMs)->toBe(1200);
});

test('a hit carries metadata and highlighted snippets', function (): void {
    $path = 'romane/maddrax/001 - Der Gott aus dem Eis.txt';
    $this->fakeEngine([$path => 'Hier kämpft Aruula.'], meta: ['mode' => 'lexical', 'duration_ms' => 7]);
    $this->createRoman($path, 'maddrax', 1, '2000-02-08');

    $result = $this->runSearch('Aruula');

    expect($result->hits)->toBe([[
        'cycle' => 'Maddrax - Die dunkle Zukunft der Erde',
        'romanNr' => '001',
        'title' => 'Der Gott aus dem Eis',
        'serie' => 'maddrax',
        'erstveroeffentlichtAm' => '2000-02-08',
        'erstveroeffentlichtAmFormatted' => '08.02.2000',
        'snippets' => ['Hier kämpft <mark>Aruula</mark>.'],
    ]])
        ->and($result->total)->toBe(1)
        ->and($result->lastPage)->toBe(1)
        ->and($result->serienCounts)->toBe(['maddrax' => 1])
        ->and($result->candidatesTruncated)->toBeFalse()
        ->and($result->searchMode)->toBe('lexical')
        ->and($result->durationMs)->toBe(7);
});

test('an unknown series gets a readable name', function (): void {
    $this->fakeEngine(['romane/neue-reihe/001 - Start.txt' => 'Aruula.']);

    expect($this->runSearch('Aruula')->hits[0]['cycle'])->toBe('Neue Reihe');
});

test('each page holds five hits', function (): void {
    $this->fakeEngine($this->numberedNovels('maddrax', 7));

    $first = $this->runSearch('Aruula');
    $second = $this->runSearch('Aruula', page: 2);

    expect(array_column($first->hits, 'romanNr'))->toBe(['001', '002', '003', '004', '005'])
        ->and(array_column($second->hits, 'romanNr'))->toBe(['006', '007'])
        ->and($second->total)->toBe(7)
        ->and($second->lastPage)->toBe(2);
});

test('several terms must all occur in the novel text', function (): void {
    $this->fakeEngine(['romane/maddrax/001 - Beide.txt' => 'Matthew trifft Aruula.', 'romane/maddrax/002 - Einer.txt' => 'Matthew ist allein.']);

    expect(array_column($this->runSearch('Matthew Aruula')->hits, 'title'))->toBe(['Beide']);
});

test('the series filter limits hits but not the series counts', function (array $serien, array $titles): void {
    $this->fakeEngine(['romane/maddrax/001 - Maddrax.txt' => 'Aruula.', 'romane/2012/001 - Komet.txt' => 'Aruula.']);

    $result = $this->runSearch('Aruula', $serien);

    expect(array_column($result->hits, 'title'))->toBe($titles)
        ->and($result->serienCounts)->toBe(['maddrax' => 1, '2012' => 1]);
})->with([
    'no selection' => [[], ['Maddrax', 'Komet']],
    'one series' => [['maddrax'], ['Maddrax']],
    'numeric series as text' => [['2012'], ['Komet']],
    'numeric series as array key' => [[2012], ['Komet']],
]);

test('sorting applies to all hits before the page is cut', function (): void {
    $files = $this->numberedNovels('maddrax', 6);
    $this->fakeEngine($files);
    foreach (array_keys($files) as $index => $path) {
        $this->createRoman($path, 'maddrax', $index + 1, sprintf('20%02d-01-01', 20 - $index));
    }

    $result = $this->runSearch('Aruula', sort: KompendiumSearchSorter::SORT_FIRST_PUBLISHED, direction: KompendiumSearchSorter::DIRECTION_ASC);

    expect(array_column($result->hits, 'romanNr'))->toBe(['006', '005', '004', '003', '002']);
});

test('a truncated scan always offers a further page', function (): void {
    config(['kompendium.post_filter.initial_batch_size' => 5, 'kompendium.post_filter.max_candidates_per_request' => 5]);
    $this->fakeEngine($this->numberedNovels('maddrax', 9));

    $result = $this->runSearch('"Aruula"');

    expect($result->candidatesTruncated)->toBeTrue()
        ->and($result->scannedCandidates)->toBe(5)
        ->and($result->total)->toBe(5)
        ->and($result->lastPage)->toBe(2);
});

test('a query the index cannot narrow down scans all indexed novels', function (): void {
    $path = 'romane/maddrax/001 - Name.txt';
    $this->fakeEngine([$path => 'Mein Name ist │┼╟║│.'], paths: []);
    $this->createRoman($path, 'maddrax', 1);

    $result = $this->runSearch('│┼╟║│');

    expect($result->total)->toBe(1)
        ->and($result->searchMode)->toBe('lexical')
        ->and($result->durationMs)->toBeNull();
});

test('unsafe index paths are dropped and logged', function (string $path): void {
    Log::shouldReceive('warning')->once()->withArgs(fn (string $message): bool => str_contains($message, $path));
    $this->fakeEngine(['romane/maddrax/001 - Echt.txt' => 'Aruula.'], paths: [$path, 'romane/maddrax/001 - Echt.txt']);

    $result = $this->runSearch('Aruula');

    expect($result->total)->toBe(1)
        ->and($result->hits[0]['title'])->toBe('Echt');
})->with(['traversal' => ['romane/../../.env'], 'other directory' => ['andere/datei.txt']]);

test('a deleted file is skipped and logged', function (): void {
    Log::shouldReceive('info')->once()->withArgs(fn (string $message): bool => str_contains($message, '002 - Weg.txt'));
    $this->fakeEngine(['romane/maddrax/001 - Da.txt' => 'Aruula.'], paths: ['romane/maddrax/001 - Da.txt', 'romane/maddrax/002 - Weg.txt']);

    expect(array_column($this->runSearch('Aruula')->hits, 'title'))->toBe(['Da']);
});

test('an unnumbered file stays searchable and is logged', function (): void {
    Log::shouldReceive('warning')->once()->withArgs(fn (string $message): bool => str_contains($message, 'Sonderband'));
    $this->fakeEngine(['romane/maddrax/Sonderband.txt' => 'Aruula.']);

    $hit = $this->runSearch('Aruula')->hits[0];

    expect($hit['romanNr'])->toBe('???')
        ->and($hit['title'])->toBe('Sonderband');
});
