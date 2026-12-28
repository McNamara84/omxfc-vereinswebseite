<?php

namespace App\Models;

use App\Support\Euro;
use Database\Factories\BaxxPackageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $baxx
 * @property int $price_cents
 * @property bool $is_active
 */
class BaxxPackage extends Model
{
    /** @use HasFactory<BaxxPackageFactory> */
    use HasFactory;

    #[\Override]
    protected $fillable = [
        'baxx',
        'price_cents',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'baxx' => 'integer',
            'price_cents' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function label(): string
    {
        return $this->baxx.' Baxx für '.Euro::format($this->price_cents);
    }
}
