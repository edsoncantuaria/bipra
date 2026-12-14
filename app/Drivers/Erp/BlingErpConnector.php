<?php

namespace App\Drivers\Erp;

use App\Domain\Bling\BlingSyncService;
use App\Drivers\Contracts\ErpConnector;
use App\Models\BlingSyncLog;
use App\Models\Product;
use App\Models\Sale;

/**
 * Conector ERP do Bling (API v3). Sem conta conectada, opera em modo
 * teste: registra a simulação no log de sincronização e avisa no retorno.
 */
class BlingErpConnector implements ErpConnector
{
    public function __construct(private readonly BlingSyncService $sync) {}

    public function name(): string
    {
        return 'bling';
    }

    public function pushSale(Sale $sale): array
    {
        $log = $this->sync->syncSale($sale);

        return [
            'synced' => $log->status === BlingSyncLog::STATUS_OK,
            'message' => (string) $log->message,
            'external_id' => $log->external_id,
        ];
    }

    public function syncStock(Product $product): array
    {
        $log = $this->sync->syncStock($product);

        return [
            'synced' => $log->status === BlingSyncLog::STATUS_OK,
            'message' => (string) $log->message,
        ];
    }
}
