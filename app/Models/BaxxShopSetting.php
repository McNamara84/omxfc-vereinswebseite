<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Einzige Zeile mit den Einstellungen der Seite „Baxx kaufen“.
 *
 * @property bool $is_active
 */
class BaxxShopSetting extends Model
{
    #[\Override]
    protected $fillable = ['is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public static function pageIsActive(): bool
    {
        return (bool) static::query()->value('is_active');
    }

    public static function setPageActive(bool $active): void
    {
        static::query()->firstOrNew()->fill(['is_active' => $active])->save();
    }
}
