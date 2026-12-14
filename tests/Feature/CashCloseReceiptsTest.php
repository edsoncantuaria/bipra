<?php

namespace Tests\Feature;

use App\Domain\Cash\CashRegisterService;
use App\Domain\Sales\SaleService;
use App\Models\Product;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CashCloseReceiptsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{Store, User} */
    private function storeWithOwner(string $email = 'dono@loja.test'): array
    {
        $store = Store::create(['name' => 'Loja Teste', 'city' => 'Rio de Janeiro']);
        $owner = User::create([
            'store_id' => $store->id,
            'name' => 'Dono',
            'email' => $email,
            'role' => User::ROLE_OWNER,
            'password' => Hash::make('SenhaForte123!'),
            'pin_hash' => Hash::make('1234'),
        ]);

        return [$store, $owner];
    }

    public function test_close_redirects_to_detail_with_conference_thermal_and_pdf(): void
    {
        Mail::fake();
        [$store, $owner] = $this->storeWithOwner();
        $product = Product::create([
            'store_id' => $store->id, 'name' => 'Café coado',
            'price_cents' => 1000, 'stock_qty' => 10, 'track_stock' => true,
        ]);

        $cash = app(CashRegisterService::class);
        $register = $cash->open($store, $owner, 10000);
        app(SaleService::class)->create(
            $store, $owner,
            [['product_id' => $product->id, 'qty' => 2]],
            [['method' => SalePayment::METHOD_CASH, 'amount_cents' => 2000]],
        );
        $cash->recordMovement($register, $owner, 'withdrawal', 5000, 'Depósito no banco', 'Banco');

        // Gaveta esperada: 100,00 + 20,00 - 50,00 = 70,00. Contado: 65,00.
        $response = $this->actingAs($owner)->post(route('cash.close'), [
            'counted' => ['cash' => '65,00'],
            'difference_reason' => 'Faltou uma nota de cinco na conferência.',
            'notes' => 'Turno da manhã.',
        ]);

        $response->assertRedirect(route('cash.show', $register));
        $register->refresh();
        $this->assertSame(-500, $register->difference_cents);

        $this->actingAs($owner)->get(route('cash.show', $register))
            ->assertOk()
            ->assertSee('Fechamento do turno #'.$register->code)
            ->assertSee('Conferência por forma de pagamento')
            ->assertSee('sessenta e cinco reais')
            ->assertSee('Sangria')
            ->assertSee('Depósito no banco');

        $this->actingAs($owner)->get(route('cash.thermal', ['register' => $register, 'w' => 58]))
            ->assertOk()
            ->assertSee('FECHAMENTO DE CAIXA (Z)')
            ->assertSee('DIFERENÇA');

        $pdf = $this->actingAs($owner)->get(route('cash.pdf', $register));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Histórico aparece mesmo sem caixa aberto.
        $this->actingAs($owner)->get(route('cash.index'))
            ->assertOk()
            ->assertSee('Histórico de turnos')
            ->assertSee('Conferência');
    }

    public function test_receipt_pdf_has_amount_in_words_and_other_store_cannot_see_close(): void
    {
        Mail::fake();
        [$store, $owner] = $this->storeWithOwner();
        [, $outsider] = $this->storeWithOwner('outro@loja.test');
        $product = Product::create([
            'store_id' => $store->id, 'name' => 'Pão de queijo',
            'price_cents' => 12345, 'stock_qty' => 3, 'track_stock' => true,
        ]);

        $cash = app(CashRegisterService::class);
        $register = $cash->open($store, $owner, 0);
        $sale = app(SaleService::class)->create(
            $store, $owner,
            [['product_id' => $product->id, 'qty' => 1]],
            [['method' => SalePayment::METHOD_PIX, 'amount_cents' => 12345]],
        );

        $html = view('pdf.receipt', ['sale' => $sale->load(['store', 'items', 'payments', 'installments', 'operator'])])->render();
        $this->assertStringContainsString(
            'cento e vinte e três reais e quarenta e cinco centavos',
            $html,
        );

        $this->actingAs($outsider)->get(route('cash.show', $register))->assertNotFound();
        $this->actingAs($outsider)->get(route('cash.pdf', $register))->assertNotFound();
        $this->actingAs($outsider)->get(route('cash.thermal', $register))->assertNotFound();
    }
}
