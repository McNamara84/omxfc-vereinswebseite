<?php

namespace App\Livewire\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\WithPagination;

trait PaginatesLists
{
    use WithPagination;

    private const int ROWS_PER_PAGE = 25;

    /** A page beyond the end, for example after a deletion, shows the last page instead of an empty list. */
    private function pageOf(Builder|Relation $query, string $pageName): LengthAwarePaginator
    {
        $page = $query->paginate(self::ROWS_PER_PAGE, pageName: $pageName);
        if ($page->currentPage() > $page->lastPage()) {
            $this->setPage($page->lastPage(), $pageName);
            $page = $query->paginate(self::ROWS_PER_PAGE, pageName: $pageName);
        }

        return $page;
    }

    /**
     * Every word has to occur in one of the columns.
     *
     * @param  list<string>  $columns
     */
    private function whereWords(Builder|Relation $query, array $columns, string $search): void
    {
        foreach (preg_split('/\s+/u', $search, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            // MySQL and SQLite disagree on the default escape character, so name one.
            $pattern = '%'.preg_replace('/[!%_]/', '!$0', $word).'%';
            $query->where(function (Builder $either) use ($columns, $pattern): void {
                foreach ($columns as $column) {
                    $either->orWhereRaw($either->getGrammar()->wrap($column)." like ? escape '!'", [$pattern]);
                }
            });
        }
    }
}
