<?php

namespace App\Domain\Bling;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Carbon;

/**
 * Mapeamento Bipra → Bling API v3 (produtos, pedidos de venda e estoque).
 * Valores monetários saem em reais com duas casas, como a API espera.
 */
final class BlingPayloads
{
    /** @return array<string, mixed> */
    public static function product(Product $product): array
    {
        return [
            'nome' => $product->displayName(),
            'codigo' => $product->sku ?: 'BIPRA-'.$product->id,
            'preco' => self::reais($product->price_cents),
            'tipo' => 'P',
            'situacao' => $product->is_active ? 'A' : 'I',
            'formato' => 'S',
            'unidade' => $product->unit ?: 'UN',
            'gtin' => $product->barcode ?: null,
            'estoque' => ['minimo' => $product->min_stock_qty],
        ];
    }

    /** @return array<string, mixed> */
    public static function saleOrder(Sale $sale): array
    {
        $sale->loadMissing(['items.product', 'payments']);

        return [
            'numeroLoja' => $sale->formattedCode(),
            'data' => Carbon::parse($sale->sold_at)->format('Y-m-d'),
            'contato' => ['nome' => $sale->customer_name ?: 'Consumidor final'],
            'itens' => $sale->items()->with('product')->get()->map(fn (SaleItem $item) => [
                'codigo' => $item->product?->sku ?: 'BIPRA-'.($item->product_id ?? $item->id),
                'descricao' => $item->product_name.($item->product_variant ? ' ('.$item->product_variant.')' : ''),
                'quantidade' => $item->qty,
                'valor' => self::reais($item->unit_price_cents),
            ])->values()->all(),
            'desconto' => ['valor' => self::reais($sale->discount_cents), 'unidade' => 'REAL'],
            'observacoes' => 'Pedido gerado pelo Bipra (recibo '.$sale->formattedCode().').',
        ];
    }

    /** @return array<string, mixed> */
    public static function stockBalance(Product $product, ?string $externalId = null): array
    {
        return [
            'produto' => array_filter([
                'id' => $externalId !== null && is_numeric($externalId) ? (int) $externalId : null,
                'codigo' => $product->sku ?: 'BIPRA-'.$product->id,
            ], fn ($value) => $value !== null),
            'quantidade' => $product->stock_qty,
            'observacoes' => 'Saldo sincronizado pelo Bipra.',
        ];
    }

    private static function reais(int $cents): float
    {
        return round($cents / 100, 2);
    }
}
