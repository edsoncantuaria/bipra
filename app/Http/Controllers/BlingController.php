<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditService;
use App\Domain\Bling\BlingClient;
use App\Domain\Bling\BlingSyncService;
use App\Models\BlingSyncLog;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Throwable;

class BlingController extends Controller
{
    public function __construct(
        private readonly BlingClient $client,
        private readonly BlingSyncService $sync,
        private readonly AuditService $audit,
    ) {}

    public function connect(Request $request): RedirectResponse
    {
        Gate::authorize('manage-integrations');

        if (! $this->client->credentialsConfigured()) {
            return back()->withErrors([
                'bling' => 'Credenciais do aplicativo Bling não configuradas. Defina BLING_CLIENT_ID e BLING_CLIENT_SECRET no servidor e tente de novo.',
            ]);
        }

        $state = Str::random(40);
        $request->session()->put('bling_oauth_state', $state);

        return redirect()->away($this->client->authorizeUrl(route('integrations.bling.callback'), $state));
    }

    public function callback(Request $request): RedirectResponse
    {
        Gate::authorize('manage-integrations');
        /** @var User $user */
        $user = $request->user();

        $expectedState = $request->session()->pull('bling_oauth_state');
        if (! $expectedState || ! hash_equals($expectedState, (string) $request->query('state'))) {
            return redirect()->route('integrations.index')
                ->withErrors(['bling' => 'Retorno do Bling com estado inválido. Inicie a conexão novamente.']);
        }

        if (! filled($request->query('code'))) {
            return redirect()->route('integrations.index')
                ->withErrors(['bling' => 'O Bling não devolveu o código de autorização.']);
        }

        try {
            $connection = $this->sync->connectionFor($user->store);
            $this->client->exchangeCode($connection, (string) $request->query('code'), route('integrations.bling.callback'));
            $this->audit->log($user->store_id, $user, 'bling.connected', 'bling_connection', $connection->id, [], $request->ip());

            return redirect()->route('integrations.index')
                ->with('toast', 'Conta Bling conectada. Sincronizações passam a enviar de verdade.');
        } catch (Throwable $e) {
            return redirect()->route('integrations.index')->withErrors(['bling' => $e->getMessage()]);
        }
    }

    public function disconnect(Request $request): RedirectResponse
    {
        Gate::authorize('manage-integrations');
        /** @var User $user */
        $user = $request->user();

        $connection = $this->sync->connectionFor($user->store);
        $connection->update([
            'access_token' => null,
            'refresh_token' => null,
            'expires_at' => null,
            'connected_at' => null,
        ]);
        $this->audit->log($user->store_id, $user, 'bling.disconnected', 'bling_connection', $connection->id, [], $request->ip());

        return back()->with('toast', 'Bling desconectado. Sincronizações voltam ao modo teste.');
    }

    public function sync(Request $request, string $kind): RedirectResponse
    {
        Gate::authorize('manage-integrations');
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;

        $logs = match ($kind) {
            'produtos' => $store->products()->where('is_active', true)->orderBy('name')->limit(100)->get()
                ->map(fn ($product) => $this->sync->syncProduct($product)),
            'estoque' => $store->products()->where('is_active', true)->where('track_stock', true)->orderBy('name')->limit(100)->get()
                ->map(fn ($product) => $this->sync->syncStock($product)),
            'vendas' => $store->sales()->whereIn('status', Sale::SOLD_STATUSES)->latest('sold_at')->limit(20)->get()
                ->map(fn ($sale) => $this->sync->syncSale($sale)),
            'trazer-produtos' => collect([$this->sync->pullProducts($store)]),
            default => abort(404),
        };

        $simulated = $logs->where('status', BlingSyncLog::STATUS_SIMULATED)->count();
        $errors = $logs->where('status', BlingSyncLog::STATUS_ERROR)->count();
        $ok = $logs->where('status', BlingSyncLog::STATUS_OK)->count();

        $message = match (true) {
            $logs->isEmpty() => 'Nada para sincronizar ainda.',
            $simulated > 0 => "Modo teste: {$simulated} registro(s) simulado(s) no log, nada foi enviado ao Bling.",
            $errors > 0 => "{$ok} enviado(s), {$errors} com erro. Veja o log e reprocesse.",
            default => "{$ok} registro(s) enviado(s) ao Bling.",
        };

        return back()->with('toast', $message);
    }

    public function retry(Request $request, BlingSyncLog $log): RedirectResponse
    {
        Gate::authorize('manage-integrations');
        /** @var User $user */
        $user = $request->user();
        abort_unless($log->store_id === $user->store_id, 404);

        $result = $this->sync->retry($log);

        return back()->with('toast', (string) $result->message);
    }
}
