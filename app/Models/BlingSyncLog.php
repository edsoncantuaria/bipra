<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlingSyncLog extends Model
{
    public const KIND_PRODUCT = 'product';

    public const KIND_SALE = 'sale';

    public const KIND_STOCK = 'stock';

    public const KIND_PULL_PRODUCTS = 'pull_products';

    public const STATUS_OK = 'ok';

    public const STATUS_ERROR = 'erro';

    public const STATUS_SIMULATED = 'simulado';

    public const MODE_TEST = 'teste';

    public const MODE_LIVE = 'producao';

    protected $fillable = [
        'store_id',
        'kind',
        'reference',
        'reference_id',
        'status',
        'mode',
        'external_id',
        'message',
        'payload',
        'attempts',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempts' => 'integer',
            'reference_id' => 'integer',
        ];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            self::KIND_PRODUCT => 'Produto',
            self::KIND_SALE => 'Pedido de venda',
            self::KIND_STOCK => 'Estoque',
            self::KIND_PULL_PRODUCTS => 'Trazer produtos',
            default => $this->kind,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_OK => 'Enviado',
            self::STATUS_ERROR => 'Erro',
            self::STATUS_SIMULATED => 'Simulado (teste)',
            default => $this->status,
        };
    }
}
