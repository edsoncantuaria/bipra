<?php

namespace App\Domain\Suppliers;

use App\Models\Store;
use App\Models\SupplierQuote;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Comparador de preços de fornecedores: agrupa cotações por produto
 * (vinculado ao estoque ou pelo nome normalizado), aponta o melhor preço
 * atual entre fornecedores, a economia contra o mais caro, o histórico e
 * quedas relevantes em relação à cotação anterior do mesmo fornecedor.
 */
class SupplierPriceComparator
{
    public static function normalize(string $name): string
    {
        $ascii = Str::ascii(mb_strtolower(trim($name)));
        $clean = preg_replace('/[^a-z0-9]+/', ' ', $ascii) ?? '';

        return trim(preg_replace('/\s+/', ' ', $clean) ?? '');
    }

    /**
     * Grupos por produto com best/worst (SupplierQuote), savings_cents,
     * savings_percent, latest_by_supplier, history e drop_percent.
     *
     * @return list<array<string, mixed>>
     */
    public function compare(Store $store, ?string $search = null): array
    {
        $quotes = $store->supplierQuotes()
            ->with(['supplier', 'product'])
            ->orderByDesc('quoted_at')
            ->orderByDesc('id')
            ->get();

        if ($search !== null && trim($search) !== '') {
            $needle = self::normalize($search);
            $quotes = $quotes->filter(
                fn (SupplierQuote $quote) => str_contains($quote->normalized_name, $needle)
            )->values();
        }

        $threshold = (float) config('pos.supplier_price_drop_percent', 5);

        $groups = $quotes->groupBy(
            fn (SupplierQuote $quote) => $quote->product_id !== null
                ? 'produto-'.$quote->product_id
                : 'nome-'.$quote->normalized_name
        );

        $result = [];
        foreach ($groups as $key => $history) {
            /** @var Collection<int, SupplierQuote> $history */
            $latestBySupplier = $history
                ->groupBy('supplier_id')
                ->map(fn (Collection $supplierQuotes) => $supplierQuotes->first())
                ->sortBy('price_cents')
                ->values();

            $best = $latestBySupplier->first() ?? throw new \LogicException('Grupo de cotações vazio.');
            $worst = $latestBySupplier->last() ?? $best;
            $savings = $worst->price_cents - $best->price_cents;

            // Queda: cotação mais recente contra a anterior do mesmo fornecedor.
            $dropPercent = null;
            $newest = $history->first();
            $previous = $history
                ->where('supplier_id', $newest->supplier_id)
                ->skip(1)
                ->first();
            if ($previous !== null && $previous->price_cents > 0 && $newest->price_cents < $previous->price_cents) {
                $drop = ($previous->price_cents - $newest->price_cents) / $previous->price_cents * 100;
                if ($drop >= $threshold) {
                    $dropPercent = round($drop, 1);
                }
            }

            $result[] = [
                'key' => (string) $key,
                'name' => $best->product?->displayName() ?? $best->product_name,
                'unit' => $best->unit,
                'product_id' => $best->product_id !== null ? (int) $best->product_id : null,
                'best' => $best,
                'worst' => $worst,
                'savings_cents' => $savings,
                'savings_percent' => $worst->price_cents > 0
                    ? round($savings / $worst->price_cents * 100, 1)
                    : 0.0,
                'latest_by_supplier' => $latestBySupplier,
                'history' => $history->values(),
                'drop_percent' => $dropPercent,
            ];
        }

        usort($result, fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));

        return $result;
    }
}
