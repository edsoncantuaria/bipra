<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $price_cents
 * @property Carbon $quoted_at
 */
class SupplierQuote extends Model
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_CSV = 'csv';

    protected $fillable = [
        'store_id',
        'supplier_id',
        'product_id',
        'product_name',
        'normalized_name',
        'unit',
        'price_cents',
        'quoted_at',
        'source',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'quoted_at' => 'date',
        ];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
