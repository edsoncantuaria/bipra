<?php

namespace Tests\Feature;

use App\Domain\Bling\BlingSyncService;
use App\Domain\Cash\CashRegisterService;
use App\Domain\Sales\SaleService;
use App\Models\BlingSyncLog;
use App\Models\Product;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BlingSyncTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{Store, User, Product} */
    private function storeWithProduct(): array
    {
        $store = Store::create(['name' => 'Loja Teste', 'city' => 'Rio de Janeiro']);
        $owner = User::create([
            'store_id' => $store->id, 'name' => 'Dono', 'email' => 'dono@loja.test',
            'role' => User::ROLE_OWNER, 'password' => Hash::make('SenhaForte123!'),
            'pin_hash' => Hash::make('1234'),
        ]);
        $product = Product::create([
            'store_id' => $store->id, 'name' => 'Café coado', 'sku' => 'BEB-01',
            'price_cents' => 650, 'stock_qty' => 12, 'min_stock_qty' => 2, 'track_stock' => true,
        ]);

        return [$store, $owner, $product];
    }

    public function test_test_mode_simulates_without_calling_bling_and_labels_log(): void
    {
        Http::fake();
        [$store, $owner, $product] = $this->storeWithProduct();
        $sync = app(BlingSyncService::class);

        $this->assertFalse($sync->isLive($store));

        $log = $sync->syncProduct($product);
        $this->assertSame(BlingSyncLog::STATUS_SIMULATED, $log->status);
        $this->assertSame(BlingSyncLog::MODE_TEST, $log->mode);
        $this->assertSame('BEB-01', $log->payload['codigo']);
        $this->assertSame(6.5, $log->payload['preco']);
        Http::assertNothingSent();

        // Painel mostra o modo teste de forma explícita.
        $this->actingAs($owner)->get(route('integrations.index'))
            ->assertOk()
            ->assertSee('Modo teste · sem credencial')
            ->assertSee('Simulado (teste)');

        // Sincronizar pela tela em modo teste só gera logs simulados.
        $this->actingAs($owner)->post(route('integrations.bling.sync', 'produtos'))
            ->assertRedirect()
            ->assertSessionHas('toast');
        $this->assertSame(2, BlingSyncLog::where('status', BlingSyncLog::STATUS_SIMULATED)->count());
        Http::assertNothingSent();
    }

    public function test_live_mode_sends_product_sale_and_stock_and_pull_imports(): void
    {
        Mail::fake();
        [$store, $owner, $product] = $this->storeWithProduct();

        $sync = app(BlingSyncService::class);
        $connection = $sync->connectionFor($store);
        $connection->update([
            'access_token' => 'token-de-teste',
            'refresh_token' => 'refresh-de-teste',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);

        Http::fake([
            '*api.bling.com.br/Api/v3/produtos*' => Http::sequence()
                ->push(['data' => ['id' => 991]], 201)
                ->push(['data' => [
                    ['codigo' => 'BEB-01', 'nome' => 'Café coado especial', 'preco' => 7.0, 'situacao' => 'A'],
                    ['codigo' => 'DOC-09', 'nome' => 'Bolo de cenoura', 'preco' => 12.5, 'situacao' => 'A'],
                ]], 200),
            '*api.bling.com.br/Api/v3/pedidos/vendas*' => Http::response(['data' => ['id' => 555]], 201),
            '*api.bling.com.br/Api/v3/estoques*' => Http::response(['data' => ['id' => 777]], 201),
        ]);

        $productLog = $sync->syncProduct($product);
        $this->assertSame(BlingSyncLog::STATUS_OK, $productLog->status);
        $this->assertSame('991', $productLog->external_id);

        $cash = app(CashRegisterService::class);
        $cash->open($store, $owner, 10000);
        $sale = app(SaleService::class)->create(
            $store, $owner,
            [['product_id' => $product->id, 'qty' => 2]],
            [['method' => SalePayment::METHOD_PIX, 'amount_cents' => 1300]],
        );
        $saleLog = $sync->syncSale($sale);
        $this->assertSame(BlingSyncLog::STATUS_OK, $saleLog->status);
        $this->assertSame($sale->formattedCode(), $saleLog->payload['numeroLoja']);
        $this->assertSame(6.5, $saleLog->payload['itens'][0]['valor']);

        $stockLog = $sync->syncStock($product->fresh());
        $this->assertSame(BlingSyncLog::STATUS_OK, $stockLog->status);
        $this->assertSame(991, $stockLog->payload['produto']['id']);
        $this->assertSame(10, $stockLog->payload['quantidade']);

        $pullLog = $sync->pullProducts($store);
        $this->assertSame(BlingSyncLog::STATUS_OK, $pullLog->status);
        $this->assertSame('Café coado especial', $product->fresh()->name);
        $this->assertSame(700, $product->fresh()->price_cents);
        $this->assertDatabaseHas('products', ['store_id' => $store->id, 'sku' => 'DOC-09', 'price_cents' => 1250]);

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer token-de-teste'));
    }

    public function test_api_error_is_logged_and_retry_reprocesses(): void
    {
        [$store, , $product] = $this->storeWithProduct();
        $sync = app(BlingSyncService::class);
        $sync->connectionFor($store)->update([
            'access_token' => 'token-de-teste',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);

        Http::fake([
            '*api.bling.com.br/Api/v3/produtos*' => Http::sequence()
                ->push(['error' => ['description' => 'Produto inválido']], 422)
                ->push(['data' => ['id' => 42]], 201),
        ]);

        $log = $sync->syncProduct($product);
        $this->assertSame(BlingSyncLog::STATUS_ERROR, $log->status);
        $this->assertStringContainsString('Produto inválido', (string) $log->message);

        $retry = $sync->retry($log);
        $this->assertSame(BlingSyncLog::STATUS_OK, $retry->status);
        $this->assertSame(2, $retry->attempts);
    }

    public function test_oauth_connect_requires_credentials_and_callback_validates_state(): void
    {
        [, $owner] = $this->storeWithProduct();
        config(['pos.bling.client_id' => null, 'pos.bling.client_secret' => null]);

        $this->actingAs($owner)->get(route('integrations.bling.connect'))
            ->assertRedirect()
            ->assertSessionHasErrors('bling');

        config(['pos.bling.client_id' => 'app-id', 'pos.bling.client_secret' => 'app-secret']);
        $response = $this->actingAs($owner)->get(route('integrations.bling.connect'));
        $response->assertRedirectContains('bling.com.br');
        $this->assertNotEmpty(session('bling_oauth_state'));

        $this->actingAs($owner)->get(route('integrations.bling.callback', ['code' => 'x', 'state' => 'errado']))
            ->assertRedirect(route('integrations.index'))
            ->assertSessionHasErrors('bling');
    }
}
