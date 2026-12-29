<?php

namespace App\Models;

use App\Enums\BaxxPurchaseStatus;
use App\Support\Euro;
use Database\Factories\BaxxPurchaseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Kauf eines Baxx-Pakets. Menge und Betrag stehen fest, auch wenn das Paket
 * danach geändert oder gelöscht wird. Den Status ändert nur BaxxPurchaseService.
 *
 * @property int $id
 * @property int|null $user_id
 * @property int $baxx
 * @property int $price_cents
 * @property int $fee_cents
 * @property BaxxPurchaseStatus $status
 * @property Carbon|null $reported_at
 * @property Carbon|null $paid_on
 * @property Carbon|null $confirmed_at
 * @property int|null $confirmed_by
 * @property Carbon|null $closed_at
 * @property int|null $closed_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $number
 * @property-read string $label
 * @property-read User|null $user
 * @property-read User|null $confirmer
 * @property-read User|null $closer
 */
class BaxxPurchase extends Model
{
    /** @use HasFactory<BaxxPurchaseFactory> */
    use HasFactory;

    #[\Override]
    protected $fillable = [
        'user_id',
        'baxx',
        'price_cents',
        'fee_cents',
        'status',
        'reported_at',
        'paid_on',
        'confirmed_at',
        'confirmed_by',
        'closed_at',
        'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'baxx' => 'integer',
            'price_cents' => 'integer',
            'fee_cents' => 'integer',
            'status' => BaxxPurchaseStatus::class,
            'reported_at' => 'datetime',
            'paid_on' => 'date',
            'confirmed_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('status', [BaxxPurchaseStatus::Open, BaxxPurchaseStatus::Reported]);
    }

    /**
     * Kaufnummer, die das Mitglied bei der Zahlung angibt.
     *
     * @return Attribute<string, never>
     */
    protected function number(): Attribute
    {
        return Attribute::get(fn (): string => 'BX-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT));
    }

    /**
     * @return Attribute<string, never>
     */
    protected function label(): Attribute
    {
        return Attribute::get(fn (): string => $this->baxx.' Baxx für '.Euro::format($this->price_cents));
    }
}
