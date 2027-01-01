<?php

namespace App\Models;

use App\Support\Euro;
use Database\Factories\BaxxPackageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $baxx
 * @property int $price_cents
 * @property bool $is_active
 * @property-read string $label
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

    public function savingsPercent(?int $singlePriceCents): int
    {
        if ($this->baxx <= 1 || $singlePriceCents === null) {
            return 0;
        }

        $individualTotal = $this->baxx * $singlePriceCents;
        if ($individualTotal <= $this->price_cents) {
            return 0;
        }

        // Mit den Gesamtpreisen rechnen und erst das Ergebnis auf volle Prozent abrunden.
        return intdiv(($individualTotal - $this->price_cents) * 100, $individualTotal);
    }

    public function formattedUnitPrice(): string
    {
        if ($this->price_cents < $this->baxx) {
            return 'unter '.Euro::format(1);
        }

        return Euro::format((int) round($this->price_cents / $this->baxx));
    }

    /**
     * @return Attribute<string, never>
     */
    protected function label(): Attribute
    {
        return Attribute::get(fn (): string => $this->baxx.' Baxx für '.Euro::format($this->price_cents));
    }
}
