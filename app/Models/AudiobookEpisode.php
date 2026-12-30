<?php

namespace App\Models;

use App\Enums\AudiobookEpisodeStatus;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class AudiobookEpisode extends Model
{
    use HasFactory;

    /**
     * Scale factor mapping 0–100% progress to a 0–120° hue range,
     * which covers red (0°) to green (120°) on the HSL color wheel.
     */
    private const float PROGRESS_HUE_FACTOR = 1.2;

    #[\Override]
    protected $fillable = [
        'episode_number',
        'title',
        'author',
        'planned_release_date',
        'status',
        'responsible_user_id',
        'progress',
        'notes',
        'roles_total',
        'roles_filled',
    ];

    #[\Override]
    protected $casts = [
        'status' => AudiobookEpisodeStatus::class,
    ];

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function roles(): HasMany
    {
        return $this->hasMany(AudiobookRole::class, 'episode_id');
    }

    /**
     * Hue value from 0° (red) to 120° (green) representing completion level.
     */
    public function progressHue(): float
    {
        return $this->progress * self::PROGRESS_HUE_FACTOR;
    }

    public function rolesFilledPercent(): int
    {
        if ($this->roles_total === 0) {
            return 0;
        }

        return (int) round(($this->roles_filled / $this->roles_total) * 100);
    }

    public function rolesHue(): float
    {
        return $this->rolesFilledPercent() * self::PROGRESS_HUE_FACTOR;
    }

    /**
     * Determine whether all roles for the episode are filled.
     */
    public function getAllRolesFilledAttribute(): bool
    {
        return $this->roles_total > 0 && $this->roles_filled === $this->roles_total;
    }

    /**
     * Whether at least one role has neither a member nor a named speaker.
     */
    public function hasOpenRoles(): bool
    {
        return $this->roles->contains(
            fn (AudiobookRole $role): bool => blank($role->user_id) && blank($role->speaker_name)
        );
    }

    /**
     * Only the status tells whether an episode is out, the planned date may have passed without a release.
     */
    public function isReleased(): bool
    {
        return $this->status === AudiobookEpisodeStatus::Veroeffentlichung;
    }

    /**
     * Whether the planned release period has passed without a release.
     */
    public function isOverdue(): bool
    {
        return ! $this->isReleased() && $this->planned_release_end?->lt(today()) === true;
    }

    /**
     * Determine if the episode is a special edition.
     */
    public function isSpecialEdition(): bool
    {
        return str_starts_with($this->episode_number, 'SE');
    }

    /**
     * Accessor for the episode type ("se" or "regular").
     */
    public function getEpisodeTypeAttribute(): string
    {
        return $this->isSpecialEdition() ? 'se' : 'regular';
    }

    /**
     * First day of the planned release period, always at midnight.
     */
    public function getPlannedReleaseDateParsedAttribute(): ?Carbon
    {
        return $this->parsePlannedRelease()['date'] ?? null;
    }

    /**
     * Last day on which the planned release period has not passed yet.
     */
    public function getPlannedReleaseEndAttribute(): ?Carbon
    {
        $release = $this->parsePlannedRelease();

        return match ($release['format'] ?? null) {
            'd.m.Y' => $release['date'],
            'm.Y' => $release['date']->endOfMonth()->startOfDay(),
            'Y' => $release['date']->endOfYear()->startOfDay(),
            default => null,
        };
    }

    /**
     * Whether a specific day is planned, not just a month or a year.
     */
    public function hasExactReleaseDate(): bool
    {
        return ($this->parsePlannedRelease()['format'] ?? null) === 'd.m.Y';
    }

    /**
     * Whether only a year is planned, without a month or a day.
     */
    public function hasYearOnlyReleaseDate(): bool
    {
        return ($this->parsePlannedRelease()['format'] ?? null) === 'Y';
    }

    /**
     * Name of the planned month or year, null for a specific day.
     */
    public function plannedReleasePeriodLabel(): ?string
    {
        $release = $this->parsePlannedRelease();

        return match ($release['format'] ?? null) {
            'm.Y' => $release['date']->locale('de')->translatedFormat('F Y'),
            'Y' => $release['date']->format('Y'),
            default => null,
        };
    }

    /**
     * @return array{date: Carbon, format: string}|null
     */
    private function parsePlannedRelease(): ?array
    {
        if (! $this->planned_release_date) {
            return null;
        }

        foreach (['d.m.Y', 'm.Y', 'Y'] as $format) {
            try {
                // Without "!" missing parts are filled with the current time,
                // which makes day counts depend on when they are calculated.
                $date = Carbon::createFromFormat('!'.$format, $this->planned_release_date);
            } catch (InvalidArgumentException|InvalidFormatException) {
                continue;
            }

            if ($date?->format($format) === $this->planned_release_date) {
                return ['date' => $date, 'format' => $format];
            }
        }

        return null;
    }

    /**
     * Year extracted from the planned release date.
     */
    public function getReleaseYearAttribute(): ?int
    {
        return $this->planned_release_date_parsed?->year;
    }
}
