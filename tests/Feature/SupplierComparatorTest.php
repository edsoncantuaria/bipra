<?php

namespace Tests\Feature;

use App\Domain\Suppliers\SupplierPriceComparator;
use App\Models\Product;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\SupplierQuote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SupplierComparatorTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{Store, User, User} */
    private function storeWithUsers(): array
    {
        $store = Store::create(['name' => 'Loja Teste', 'city' => 'Rio de Janeiro']);
        $owner = User::create([
            'store_id' => $store->id, 'name' => 'Dono', 'email' => 'dono@loja.test',
            'role' => User::ROLE_OWNER, 'password' => Hash::make('SenhaForte123!'),
            'pin_hash' => Hash::make('1234'),
        ]);
        $cashier = User::create([
            'store_id' => $store->id, 'name' => 'Caixa', 'email' => 'caixa@loja.test',
            'role' => User::ROLE_CASHIER, 'password' => Hash::make('SenhaForte123!'),
            'pin_hash' => Hash::make('3456'),
        ]);

        return [$store, $owner, $cashier];
    }

    private function quote(Store $store, Supplier $supplier, string $name, int $cents, string $date, ?Product $product = null): SupplierQuote
    {
        return SupplierQuote::create([
            'store_id' => $store->id,
            'supplier_id' => $supplier->id,
            'product_id' => $product?->id,
            'product_name' => $name,
            'normalized_name' => SupplierPriceComparator::normalize($name),
            'unit' => 'un',
            'price_cents' => $cents,
            'quoted_at' => $date,
        ]);
    }

    public function test_comparator_picks_best_latest_per_supplier_savings_history_and_drop(): void
    {
        [$store] = $this->storeWithUsers();
        $central = $store->suppliers()->create(['name' => 'Distribuidora Central']);
        $sul = $store->suppliers()->create(['name' => 'Atacado Sul']);

        $this->quote($store, $central, 'Café coado', 700, '2026-12-01');
        $this->quote($store, $central, 'cafe coado', 630, '2026-12-10'); // queda de 10%
        $this->quote($store, $sul, 'Café Coado', 800, '2026-12-09');
        $this->quote($store, $sul, 'Café coado', 750, '2026-12-05'); // antiga do Sul, não conta

        $groups = app(SupplierPriceComparator::class)->compare($store);

        $this->assertCount(1, $groups);
        $group = $groups[0];
        $this->assertSame('Distribuidora Central', $group['best']->supplier->name);
        $this->assertSame(630, $group['best']->price_cents);
        $this->assertSame(800, $group['worst']->price_cents);
        $this->assertSame(170, $group['savings_cents']);
        $this->assertSame(21.3, $group['savings_percent']);
        $this->assertSame(10.0, $group['drop_percent']);
        $this->assertCount(4, $group['history']);
        $this->assertCount(2, $group['latest_by_supplier']);
    }

    public function test_quote_flow_csv_import_and_role_gate(): void
    {
        [$store, $owner, $cashier] = $this->storeWithUsers();
        $product = Product::create([
            'store_id' => $store->id, 'name' => 'Café coado',
            'price_cents' => 1000, 'stock_qty' => 5, 'track_stock' => true,
        ]);

        $this->actingAs($cashier)->get(route('suppliers.index'))->assertForbidden();

        $this->actingAs($owner)->post(route('suppliers.store'), ['name' => 'Distribuidora Central'])
            ->assertRedirect()->assertSessionHas('toast');
        $supplier = $store->suppliers()->firstOrFail();

        $this->actingAs($owner)->post(route('suppliers.quotes.store'), [
            'supplier_id' => $supplier->id,
            'product_id' => $product->id,
            'product_name' => 'Café coado',
            'price' => '6,30',
            'quoted_at' => '2026-12-14',
        ])->assertRedirect()->assertSessionHas('toast');

        $this->assertDatabaseHas('supplier_quotes', [
            'store_id' => $store->id, 'product_id' => $product->id, 'price_cents' => 630,
        ]);

        // Tabela colada: cria fornecedor novo, vincula produto pelo nome e ignora linha inválida.
        $this->actingAs($owner)->post(route('suppliers.quotes.import'), [
            'table_text' => "fornecedor;produto;unidade;preço;data\n"
                ."Atacado Sul;Café coado;un;8,00;14/12/2026\n"
                ."Atacado Sul;Produto solto;cx;25,90;14/12/2026\n"
                ."linha quebrada\n",
        ])->assertRedirect()->assertSessionHas('toast');

        $this->assertDatabaseHas('suppliers', ['store_id' => $store->id, 'name' => 'Atacado Sul']);
        $this->assertDatabaseHas('supplier_quotes', [
            'product_id' => $product->id, 'price_cents' => 800, 'source' => SupplierQuote::SOURCE_CSV,
        ]);
        $this->assertDatabaseHas('supplier_quotes', [
            'product_name' => 'Produto solto', 'product_id' => null, 'price_cents' => 2590,
        ]);

        $this->actingAs($owner)->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('Comparador de fornecedores')
            ->assertSee('melhor em Distribuidora Central')
            ->assertSee('Histórico (2)');
    }

    public function test_other_store_quote_cannot_be_deleted(): void
    {
        [$store, $owner] = $this->storeWithUsers();
        $other = Store::create(['name' => 'Outra Loja', 'city' => 'Niterói']);
        $supplier = $other->suppliers()->create(['name' => 'Fornecedor alheio']);
        $quote = $this->quote($other, $supplier, 'Café coado', 500, '2026-12-14');

        $this->actingAs($owner)
            ->delete(route('suppliers.quotes.destroy', $quote))
            ->assertNotFound();
        $this->assertDatabaseHas('supplier_quotes', ['id' => $quote->id]);
    }
}
