<?php

namespace App\Http\Controllers;

use App\Domain\Suppliers\SupplierPriceComparator;
use App\Domain\Support\Money;
use App\Models\SupplierQuote;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class SupplierController extends Controller
{
    public function __construct(private readonly SupplierPriceComparator $comparator) {}

    public function index(Request $request): View
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;
        $search = trim((string) $request->query('q', ''));

        return view('suppliers.index', [
            'store' => $store,
            'search' => $search,
            'groups' => $this->comparator->compare($store, $search ?: null),
            'suppliers' => $store->suppliers()->where('is_active', true)->orderBy('name')->get(),
            'products' => $store->products()->where('is_active', true)->orderBy('name')
                ->get(['id', 'name', 'variant', 'unit', 'cost_cents']),
            'dropThreshold' => (float) config('pos.supplier_price_drop_percent', 5),
        ]);
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:240'],
        ]);

        $supplier = $user->store->suppliers()->firstOrCreate(
            ['name' => trim($data['name'])],
            ['contact' => $data['contact'] ?? null, 'notes' => $data['notes'] ?? null],
        );

        return back()->with('toast', "Fornecedor {$supplier->name} pronto para receber cotações.");
    }

    public function storeQuote(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;

        $data = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'product_id' => ['nullable', 'integer'],
            'product_name' => ['required', 'string', 'max:160'],
            'unit' => ['nullable', 'string', 'max:16'],
            'price' => ['required', 'string', 'max:30'],
            'quoted_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:240'],
        ]);

        $supplier = $store->suppliers()->find($data['supplier_id']);
        if ($supplier === null) {
            return back()->withErrors(['supplier_id' => 'Fornecedor não encontrado nesta loja.'])->withInput();
        }

        $product = ! empty($data['product_id'])
            ? $store->products()->find($data['product_id'])
            : null;

        try {
            $priceCents = Money::parseToCents($data['price']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['price' => $e->getMessage()])->withInput();
        }
        if ($priceCents <= 0) {
            return back()->withErrors(['price' => 'Informe um preço maior que zero.'])->withInput();
        }

        $name = $product?->displayName() ?? trim($data['product_name']);
        SupplierQuote::create([
            'store_id' => $store->id,
            'supplier_id' => $supplier->id,
            'product_id' => $product?->id,
            'product_name' => $name,
            'normalized_name' => SupplierPriceComparator::normalize($name),
            'unit' => trim((string) ($data['unit'] ?? '')) ?: ($product->unit ?? 'un'),
            'price_cents' => $priceCents,
            'quoted_at' => $data['quoted_at'] ?? now()->toDateString(),
            'source' => SupplierQuote::SOURCE_MANUAL,
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('toast', "Cotação de {$name} registrada: ".Money::format($priceCents)." em {$supplier->name}.");
    }

    /**
     * Importa tabela de preços colada ou em CSV:
     * fornecedor;produto;unidade;preço;data (cabeçalho opcional).
     */
    public function importQuotes(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;

        $data = $request->validate([
            'table_text' => ['nullable', 'string', 'max:200000'],
            'table_file' => ['nullable', 'file', 'max:1024'],
        ]);

        $text = trim((string) ($data['table_text'] ?? ''));
        if ($request->hasFile('table_file')) {
            $text = (string) file_get_contents($request->file('table_file')->getRealPath());
        }
        if ($text === '') {
            return back()->withErrors(['table_text' => 'Cole a tabela de preços ou envie o arquivo CSV.']);
        }

        $created = 0;
        $skipped = 0;
        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $separator = str_contains($line, ';') ? ';' : ',';
            $cols = array_map('trim', str_getcsv($line, $separator));
            if (count($cols) < 3 || SupplierPriceComparator::normalize($cols[0]) === 'fornecedor') {
                $skipped += count($cols) < 3 ? 1 : 0;

                continue;
            }

            [$supplierName, $productName] = [$cols[0], $cols[1]];
            $unit = $cols[2] !== '' && ! is_numeric(str_replace(['.', ','], '', $cols[2])) ? $cols[2] : 'un';
            $priceRaw = $unit === 'un' && count($cols) === 3 ? $cols[2] : ($cols[3] ?? '');
            $dateRaw = $cols[4] ?? null;

            try {
                $priceCents = Money::parseToCents($priceRaw);
            } catch (InvalidArgumentException) {
                $priceCents = 0;
            }
            if ($supplierName === '' || $productName === '' || $priceCents <= 0) {
                $skipped++;

                continue;
            }

            $supplier = $store->suppliers()->firstOrCreate(['name' => $supplierName]);
            $normalized = SupplierPriceComparator::normalize($productName);
            $product = $store->products()
                ->get()
                ->first(fn ($candidate) => SupplierPriceComparator::normalize($candidate->displayName()) === $normalized
                    || SupplierPriceComparator::normalize($candidate->name) === $normalized);

            SupplierQuote::create([
                'store_id' => $store->id,
                'supplier_id' => $supplier->id,
                'product_id' => $product?->id,
                'product_name' => $product?->displayName() ?? $productName,
                'normalized_name' => $normalized,
                'unit' => $unit,
                'price_cents' => $priceCents,
                'quoted_at' => $this->parseDate($dateRaw),
                'source' => SupplierQuote::SOURCE_CSV,
            ]);
            $created++;
        }

        if ($created === 0) {
            return back()->withErrors([
                'table_text' => 'Nenhuma cotação válida encontrada. Formato: fornecedor;produto;unidade;preço;data.',
            ]);
        }

        return back()->with('toast', "{$created} cotação(ões) importada(s)".($skipped > 0 ? ", {$skipped} linha(s) ignorada(s)." : '.'));
    }

    public function destroyQuote(Request $request, SupplierQuote $quote): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();
        abort_unless($quote->store_id === $user->store_id, 404);

        $quote->delete();

        return back()->with('toast', 'Cotação removida do comparador.');
    }

    private function parseDate(?string $raw): string
    {
        if ($raw === null || trim($raw) === '') {
            return now()->toDateString();
        }
        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, trim($raw))->toDateString();
            } catch (\Throwable) {
                continue;
            }
        }

        return now()->toDateString();
    }
}
