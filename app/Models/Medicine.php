<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\ArabicNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends Model
{
    use HasFactory;

    public const STATUS_LOW = 'low';

    public const STATUS_MEDIUM = 'medium';

    public const STATUS_AVAILABLE = 'available';

    /** @var list<string> */
    protected $fillable = [
        'pharmacy_id',
        'name',
        'active',
        'quantity',
        'price',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'price' => 'float',
        ];
    }

    public static function lowStockThreshold(): int
    {
        return (int) config('dawalink.low_stock_threshold', 5);
    }

    /**
     * @return BelongsTo<Pharmacy, $this>
     */
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    /**
     * @return HasMany<SupplyRequest, $this>
     */
    public function supplyRequests(): HasMany
    {
        return $this->hasMany(SupplyRequest::class);
    }

    public function stockStatus(): string
    {
        return match (true) {
            $this->quantity <= self::lowStockThreshold() => self::STATUS_LOW,
            $this->quantity <= self::lowStockThreshold() * 2 => self::STATUS_MEDIUM,
            default => self::STATUS_AVAILABLE,
        };
    }

    public function isLowStock(): bool
    {
        return $this->quantity <= self::lowStockThreshold();
    }

    /**
     * بحث بالاسم أو المادة الفعالة مع تطبيع الحروف العربية.
     *
     * @param  Builder<Medicine>  $query
     * @return Builder<Medicine>
     */
    public function scopeArabicSearch(Builder $query, ?string $term): Builder
    {
        $needle = ArabicNormalizer::normalize((string) $term);

        if ($needle === '') {
            return $query;
        }

        $pattern = '%'.$needle.'%';

        return $query->where(function (Builder $builder) use ($pattern): void {
            $builder
                ->whereRaw(ArabicNormalizer::sqlExpression('medicines.name').' LIKE ?', [$pattern])
                ->orWhereRaw(ArabicNormalizer::sqlExpression('medicines.active').' LIKE ?', [$pattern]);
        });
    }

    /**
     * @param  Builder<Medicine>  $query
     * @return Builder<Medicine>
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('quantity', '<=', self::lowStockThreshold());
    }
}
