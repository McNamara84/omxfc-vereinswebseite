<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Zuletzt an das Wiki übertragener Stand einer befristeten Gruppe. */
class MaddraxikonAccessGrant extends Model
{
    /** Zugang über die Vereinswebsite: Monatskarte, Startmonat oder freier Zugang. */
    public const string GROUP_MEMBER = 'monatskarte';

    /** Freier Zugang für aktive Autorinnen und Autoren. */
    public const string GROUP_AUTHOR = 'wiki-autor';

    #[\Override]
    protected $fillable = [
        'wiki_key',
        'wiki_user_id',
        'wiki_username',
        'group',
        'synced_until',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'wiki_user_id' => 'integer',
            'synced_until' => 'immutable_datetime',
        ];
    }

    public function scopeForWiki(Builder $query, string $wikiKey, string $group): Builder
    {
        return $query->where('wiki_key', $wikiKey)->where('group', $group);
    }
}
