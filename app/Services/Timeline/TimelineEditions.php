<?php

namespace App\Services\Timeline;

use App\Models\User;
use App\Services\Maddraxikon\MaddraxikonApiClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use stdClass;

/** @phpstan-type Preview array{teasers: list<array<string, mixed>>, throughYear: ?int} */
final class TimelineEditions
{
    /** @return Preview */
    public function publicPreview(): array
    {
        /** @var object{id: int, version: int}|null $edition */
        $edition = DB::table('timeline_editions')->where('status', 'published')->first(['id', 'version']);
        if (! $edition) {
            return ['teasers' => [], 'throughYear' => null];
        }

        // Only cache the public fields, so the homepage need not decode the entire edition.
        /** @var Preview $preview */
        $preview = Cache::remember("timeline.preview.{$edition->id}.{$edition->version}", now()->addHour(), function () use ($edition): array {
            $snapshot = $this->snapshot('published', $edition->id);
            $teasers = [];
            foreach ($snapshot['events'] as $event) {
                if ($event['preview']) {
                    $teasers[] = array_intersect_key($event, array_flip(['title', 'label', 'year', 'sources', 'world']));
                }
            }

            return ['teasers' => $teasers, 'throughYear' => $this->throughYear($snapshot['pages'])];
        });

        return $preview;
    }

    /** @param array<int,array{title:string,revision:int}> $pages */
    public function throughYear(array $pages): ?int
    {
        $years = array_filter(array_column($pages, 'title'), ctype_digit(...));

        return $years === [] ? null : (int) max($years);
    }

    /** @return array{pages: array<int, array{title: string, revision: int}>, events: array<string, array<string, mixed>>} */
    public function snapshot(string $status = 'published', ?int $id = null): array
    {
        $json = DB::table('timeline_editions')->where('status', $status)
            ->when($id !== null, fn ($query) => $query->where('id', $id))
            ->value('snapshot');

        return $json === null ? ['pages' => [], 'events' => []] : json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return list<string> */
    public function titles(): array
    {
        return File::json(database_path('data/timeline-sources.json'));
    }

    public function latest(bool $lock = false): stdClass
    {
        return DB::table('timeline_editions')->latest('id')->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();
    }

    /** Assemble a complete candidate outside the transaction. Never replace an open review. */
    public function sync(MaddraxikonApiClient $client, TimelineParser $parser, bool $dryRun, bool $retry): string
    {
        $last = $this->latest();
        if ($last->status === 'pending') {
            return 'Ein Entwurf wartet bereits auf die AG Maddraxikon.';
        }

        $previous = json_decode($last->snapshot, true, flags: JSON_THROW_ON_ERROR);
        $current = $last->status === 'published' ? $previous : $this->snapshot();
        $titles = $this->titles();
        $articles = $client->timelineArticles($titles);
        $reference = $current['events'] === [] ? $previous : $current;
        if (isset($articles['2012']) && ! isset($reference['pages'][$articles['2012']['id']])) {
            // The migration may have deferred the extension while an older review was open.
            $reference = TimelineExpansion2012::extend($reference);
        }
        if (isset($articles['2516']) && ! isset($reference['pages'][$articles['2516']['id']])) {
            $reference = TimelineExpansion2516::extend($reference);
        }
        if (isset($articles['2556']) && ! isset($reference['pages'][$articles['2556']['id']])) {
            $reference = TimelineExpansion2556::extend($reference);
        }
        $pages = $events = [];
        foreach ($titles as $title) {
            if (! isset($articles[$title])) {
                continue;
            }
            $article = $articles[$title];
            $page = $article['id'];
            $pages[$page] = ['title' => $title, 'revision' => $article['revision']];
            foreach ($parser->parse($page, $title, $article['content']) as $id => $event) {
                $saved = $reference['events'][$id] ?? $previous['events'][$id] ?? null;
                if ($saved !== null) {
                    $event['title'] = $saved['title'];
                    $event['level'] = min($saved['level'], $event['year'] === null ? 2 : ($event['day'] === null ? 3 : 4));
                    $event['preview'] = $saved['preview'];
                }
                $events[$id] = $event;
            }
        }
        if ($events === [] || array_diff_key($current['pages'] + $previous['pages'], $pages)) {
            throw new RuntimeException('Ein Zeitartikel fehlt. Der bisherige Stand bleibt erhalten.');
        }
        if ($previous['pages'] === $pages && ! ($retry && $last->status === 'rejected')) {
            return 'Die Wiki-Fassungen sind unverändert.';
        }
        if ($dryRun) {
            return count($events).' Ereignisse geprüft. Kein Entwurf gespeichert.';
        }

        DB::transaction(function () use ($last, $pages, $events): void {
            if ($this->latest(true)->id !== $last->id) {
                throw new RuntimeException('Der Stand hat sich während des Imports geändert.');
            }
            DB::table('timeline_editions')->insert([
                'snapshot' => json_encode(compact('pages', 'events'), JSON_THROW_ON_ERROR),
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return count($events).' Ereignisse der AG zur Prüfung vorgelegt.';
    }

    /** @param array<string,mixed> $input */
    public function review(User $user, array $input): void
    {
        DB::transaction(function () use ($user, $input): void {
            $edition = $this->latest(true);
            abort_unless(app(TimelineAccess::class)->editor($user), 403);
            abort_unless($edition->status === 'pending' && $edition->id === (int) $input['edition']
                && $edition->version === (int) $input['version'], 409, 'Bitte lade den aktuellen Entwurf.');
            $snapshot = json_decode($edition->snapshot, true, flags: JSON_THROW_ON_ERROR);
            $changes = ['version' => $edition->version + 1, 'updated_at' => now()];
            if ($input['action'] === 'edit') {
                $id = $input['event'];
                abort_unless(isset($snapshot['events'][$id]), 404);
                $event = &$snapshot['events'][$id];
                $level = (int) $input['level'];
                if (($level >= 3 && $event['year'] === null) || ($level === 4 && $event['day'] === null)) {
                    throw ValidationException::withMessages(['level' => 'Für diese Zoomstufe fehlt eine ausreichend genaue Datierung.']);
                }
                $event['title'] = $input['title'];
                $event['level'] = $level;
                $event['preview'] = (bool) ($input['preview'] ?? false);
                $changes['snapshot'] = json_encode($snapshot, JSON_THROW_ON_ERROR);
            } else {
                $publish = $input['action'] === 'publish';
                if ($publish) {
                    $milestones = array_filter($snapshot['events'], fn ($event) => $event['level'] === 1);
                    if (count($milestones) !== 10 || count(array_filter($snapshot['events'], fn ($event) => $event['preview'])) > 3) {
                        throw ValidationException::withMessages(['edition' => 'Wähle genau zehn Meilensteine und höchstens drei Vorschaukarten.']);
                    }
                    $removed = array_diff_key($this->snapshot()['events'], $snapshot['events']);
                    if ($removed !== [] && empty($input['removals'])) {
                        throw ValidationException::withMessages(['removals' => 'Bitte bestätige die aufgelisteten Entfernungen.']);
                    }
                    DB::table('timeline_editions')->where('status', 'published')->update(['status' => 'archived']);
                }
                $changes += [
                    'status' => $publish ? 'published' : 'rejected',
                    'reviewed_by' => $user->id, 'reviewed_at' => now(), 'reason' => $input['reason'] ?? null,
                ];
            }
            DB::table('timeline_editions')->where('id', $edition->id)->update($changes);
        });
    }
}
