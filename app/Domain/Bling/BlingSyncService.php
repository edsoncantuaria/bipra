<?php

namespace App\Domain\Bling;

use App\Models\BlingConnection;
use App\Models\BlingSyncLog;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sincronização loja ↔ Bling: produtos, pedidos de venda e estoque.
 *
 * Sem credencial conectada roda em MODO TESTE: monta o payload real que
 * seria enviado, grava no log como "simulado" e não chama a API. Com a
 * conta conectada (OAuth2), envia de verdade e registra o id externo.
 */
class BlingSyncService
{
    public function __construct(private readonly BlingClient $client) {}

    public function connectionFor(Store $store): BlingConnection
    {
        return BlingConnection::firstOrCreate(['store_id' => $store->id]);
    }

    public function isLive(Store $store): bool
    {
        return $this->connectionFor($store)->isConnected();
    }

    public function mode(Store $store): string
    {
        return $this->isLive($store) ? BlingSyncLog::MODE_LIVE : BlingSyncLog::MODE_TEST;
    }

    public function syncProduct(Product $product): BlingSyncLog
    {
        return $this->send(
            Store::query()->findOrFail($product->store_id),
            BlingSyncLog::KIND_PRODUCT,
            $product->displayName(),
            $product->id,
            BlingPayloads::product($product),
            fn (BlingConnection $c, array $payload) => $this->client->post($c, '/produtos', $payload),
        );
    }

    public function syncSale(Sale $sale): BlingSyncLog
    {
        return $this->send(
            Store::query()->findOrFail($sale->store_id),
            BlingSyncLog::KIND_SALE,
            $sale->formattedCode(),
            $sale->id,
            BlingPayloads::saleOrder($sale),
            fn (BlingConnection $c, array $payload) => $this->client->post($c, '/pedidos/vendas', $payload),
        );
    }

    public function syncStock(Product $product): BlingSyncLog
    {
        $externalId = BlingSyncLog::query()
            ->where('store_id', $product->store_id)
            ->where('kind', BlingSyncLog::KIND_PRODUCT)
            ->where('reference_id', $product->id)
            ->where('status', BlingSyncLog::STATUS_OK)
            ->latest()
            ->value('external_id');

        return $this->send(
            Store::query()->findOrFail($product->store_id),
            BlingSyncLog::KIND_STOCK,
            $product->displayName(),
            $product->id,
            BlingPayloads::stockBalance($product, $externalId),
            fn (BlingConnection $c, array $payload) => $this->client->post($c, '/estoques', $payload),
        );
    }

    /**
     * Traz produtos do Bling para o estoque local (casa por SKU/código).
     * Em modo teste não importa nada e registra a simulação.
     */
    public function pullProducts(Store $store): BlingSyncLog
    {
        $connection = $this->connectionFor($store);

        if (! $connection->isConnected()) {
            return $this->log($store, BlingSyncLog::KIND_PULL_PRODUCTS, 'Catálogo do Bling', null,
                BlingSyncLog::STATUS_SIMULATED, BlingSyncLog::MODE_TEST,
                'Modo teste: nenhum produto foi trazido. Conecte a conta Bling para importar o catálogo.',
                ['endpoint' => 'GET /produtos']);
        }

        try {
            $response = $this->client->get($connection, '/produtos', ['limite' => 100]);
            $items = (array) ($response['data'] ?? []);
            $created = 0;
            $updated = 0;

            foreach ($items as $item) {
                $sku = trim((string) ($item['codigo'] ?? ''));
                $name = trim((string) ($item['nome'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $product = $sku !== ''
                    ? $store->products()->where('sku', $sku)->first()
                    : null;
                $data = [
                    'name' => $name,
                    'sku' => $sku ?: null,
                    'price_cents' => (int) round(((float) ($item['preco'] ?? 0)) * 100),
                    'is_active' => ($item['situacao'] ?? 'A') === 'A',
                ];
                if ($product) {
                    $product->update($data);
                    $updated++;
                } else {
                    $store->products()->create($data + ['stock_qty' => 0, 'track_stock' => true]);
                    $created++;
                }
            }

            $connection->update(['last_sync_at' => now()]);

            return $this->log($store, BlingSyncLog::KIND_PULL_PRODUCTS, 'Catálogo do Bling', null,
                BlingSyncLog::STATUS_OK, BlingSyncLog::MODE_LIVE,
                "{$created} produto(s) criado(s), {$updated} atualizado(s) a partir do Bling.",
                ['recebidos' => count($items)]);
        } catch (Throwable $e) {
            return $this->log($store, BlingSyncLog::KIND_PULL_PRODUCTS, 'Catálogo do Bling', null,
                BlingSyncLog::STATUS_ERROR, BlingSyncLog::MODE_LIVE, $e->getMessage(), ['endpoint' => 'GET /produtos']);
        }
    }

    /**
     * Reprocessa um log de erro ou simulado (ex.: depois de conectar).
     */
    public function retry(BlingSyncLog $log): BlingSyncLog
    {
        $store = $log->store;
        $result = match ($log->kind) {
            BlingSyncLog::KIND_PRODUCT => ($p = $store->products()->find($log->reference_id))
                ? $this->syncProduct($p) : null,
            BlingSyncLog::KIND_STOCK => ($p = $store->products()->find($log->reference_id))
                ? $this->syncStock($p) : null,
            BlingSyncLog::KIND_SALE => ($s = $store->sales()->find($log->reference_id))
                ? $this->syncSale($s) : null,
            BlingSyncLog::KIND_PULL_PRODUCTS => $this->pullProducts($store),
            default => null,
        };

        if ($result === null) {
            $log->update([
                'status' => BlingSyncLog::STATUS_ERROR,
                'message' => 'Registro original não existe mais; nada para reprocessar.',
                'attempts' => $log->attempts + 1,
            ]);

            return $log->fresh();
        }

        $result->update(['attempts' => $log->attempts + 1]);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  callable(BlingConnection, array<string, mixed>): array<string, mixed>  $call
     */
    private function send(Store $store, string $kind, string $reference, ?int $referenceId, array $payload, callable $call): BlingSyncLog
    {
        $connection = $this->connectionFor($store);

        if (! $connection->isConnected()) {
            return $this->log($store, $kind, $reference, $referenceId,
                BlingSyncLog::STATUS_SIMULATED, BlingSyncLog::MODE_TEST,
                'Modo teste: payload montado e registrado, nada foi enviado ao Bling. Conecte a conta para enviar.',
                $payload);
        }

        try {
            $response = $call($connection, $payload);
            $externalId = $response['data']['id'] ?? $response['id'] ?? null;
            $connection->update(['last_sync_at' => now()]);

            return $this->log($store, $kind, $reference, $referenceId,
                BlingSyncLog::STATUS_OK, BlingSyncLog::MODE_LIVE,
                'Enviado ao Bling.'.($externalId ? ' Id externo: '.$externalId.'.' : ''),
                $payload, $externalId !== null ? (string) $externalId : null);
        } catch (Throwable $e) {
            return $this->log($store, $kind, $reference, $referenceId,
                BlingSyncLog::STATUS_ERROR, BlingSyncLog::MODE_LIVE,
                Str::limit($e->getMessage(), 500), $payload);
        }
    }

    /** @param array<string, mixed>|null $payload */
    private function log(
        Store $store,
        string $kind,
        string $reference,
        ?int $referenceId,
        string $status,
        string $mode,
        string $message,
        ?array $payload = null,
        ?string $externalId = null,
    ): BlingSyncLog {
        return BlingSyncLog::create([
            'store_id' => $store->id,
            'kind' => $kind,
            'reference' => Str::limit($reference, 80, ''),
            'reference_id' => $referenceId,
            'status' => $status,
            'mode' => $mode,
            'external_id' => $externalId,
            'message' => $message,
            'payload' => $payload,
            'attempts' => 1,
        ]);
    }
}
