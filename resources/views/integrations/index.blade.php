@extends('layouts.app')

@section('title', 'Integrações e API · Bipra')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Integrações, API v1 e Webhooks</h1>
            <p class="text-xs text-muted-foreground">Conexão com ERP (Bling), loja virtual ou automação com tokens por escopo e webhooks assinados.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('api.v1.openapi') }}" target="_blank" class="inline-flex h-11 items-center rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">OpenAPI JSON</a>
            <a href="{{ route('api.docs') }}" target="_blank" class="inline-flex h-10 items-center rounded-[8px] bg-primary px-4 text-sm font-semibold text-primary-foreground">Documentação da API</a>
        </div>
    </div>

    @if(session('new_api_token'))
        <div class="rounded-[6px] border border-success/40 bg-success/10 p-4 text-xs">
            <div class="font-bold text-success-text">Copie o novo token agora (não será exibido novamente):</div>
            <code class="mt-2 block break-all rounded-[8px] bg-card p-2.5 font-bold text-foreground">{{ session('new_api_token') }}</code>
        </div>
    @endif

    @if(session('new_webhook_secret'))
        <div class="rounded-[6px] border border-info/40 bg-info/10 p-4 text-xs">
            <div class="font-bold text-foreground">Segredo HMAC-SHA256 do webhook (cabeçalho X-POS-Signature):</div>
            <code class="mt-2 block break-all rounded-[8px] bg-card p-2.5 font-bold text-foreground">{{ session('new_webhook_secret') }}</code>
        </div>
    @endif

    {{-- Drivers ativos --}}
    <section class="rounded-[6px] border border-border bg-card p-6 shadow-soft">
        <h2 class="text-sm font-bold">Arquitetura de drivers ativos</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach($drivers as $kind => $name)
                <div class="rounded-[6px] bg-background p-3">
                    <div class="text-[11px] font-bold text-muted-foreground">{{ $kind }}</div>
                    <div class="mt-0.5 text-sm font-semibold">{{ ['escpos' => 'Térmica ESC/POS', 'pix_static' => 'Pix BR Code estático', 'whatsapp_link' => 'Link de WhatsApp', 'browser' => 'Impressão do navegador'][$name] ?? (str_starts_with((string) $name, 'none') ? 'Não configurado' : $name) }}</div>
                </div>
            @endforeach
        </div>
    </section>


    {{-- Bling: produtos, pedidos e estoque --}}
    <section class="rounded-[6px] border border-border bg-card p-6 shadow-soft" aria-label="Integração com o Bling">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold tracking-tight">Bling · produtos, pedidos e estoque</h2>
                <p class="mt-0.5 text-xs text-muted-foreground">Envia produtos e pedidos de venda, atualiza o saldo de estoque e traz o catálogo do Bling.</p>
            </div>
            @if($blingLive)
                <span class="rounded-[8px] bg-success/15 px-2.5 py-1 text-xs font-extrabold text-success-text">Conectado</span>
            @else
                <span class="rounded-[8px] bg-warning/15 px-2.5 py-1 text-xs font-extrabold text-warning-text">Modo teste · sem credencial</span>
            @endif
        </div>

        @if(! $blingLive)
            <p class="mt-3 rounded-[6px] border border-warning/40 bg-warning/10 px-3.5 py-2.5 text-xs font-medium">
                Modo teste honesto: as sincronizações abaixo montam o envio real e registram no log como
                <strong>simulado</strong>, mas nada sai para o Bling até a conta ser conectada.
                @if(! $blingCredentials)
                    Para conectar, defina <code>BLING_CLIENT_ID</code> e <code>BLING_CLIENT_SECRET</code> no servidor.
                @endif
            </p>
        @elseif($blingConnection->last_sync_at)
            <p class="mt-3 text-xs text-muted-foreground">Última sincronização: {{ $blingConnection->last_sync_at->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}.</p>
        @endif

        <div class="mt-4 flex flex-wrap gap-2">
            @if($blingLive)
                <form method="POST" action="{{ route('integrations.bling.disconnect') }}" data-confirm="Desconectar o Bling?" data-confirm-text="As sincronizações voltam ao modo teste e nada mais é enviado." data-confirm-label="Desconectar" data-confirm-tone="danger">
                    @csrf
                    <button type="submit" class="h-10 rounded-[8px] border border-destructive/40 px-4 text-sm font-semibold text-destructive">Desconectar</button>
                </form>
            @else
                <a href="{{ route('integrations.bling.connect') }}" class="inline-flex h-10 items-center rounded-[8px] bg-primary px-4 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">Conectar ao Bling</a>
            @endif
            <form method="POST" action="{{ route('integrations.bling.sync', 'produtos') }}">@csrf
                <button type="submit" class="h-10 rounded-[8px] border border-input bg-background px-4 text-sm font-semibold hover:bg-muted">Enviar produtos</button>
            </form>
            <form method="POST" action="{{ route('integrations.bling.sync', 'vendas') }}">@csrf
                <button type="submit" class="h-10 rounded-[8px] border border-input bg-background px-4 text-sm font-semibold hover:bg-muted">Enviar vendas recentes</button>
            </form>
            <form method="POST" action="{{ route('integrations.bling.sync', 'estoque') }}">@csrf
                <button type="submit" class="h-10 rounded-[8px] border border-input bg-background px-4 text-sm font-semibold hover:bg-muted">Atualizar estoque</button>
            </form>
            <form method="POST" action="{{ route('integrations.bling.sync', 'trazer-produtos') }}">@csrf
                <button type="submit" class="h-10 rounded-[8px] border border-input bg-background px-4 text-sm font-semibold hover:bg-muted">Trazer produtos do Bling</button>
            </form>
        </div>

        <div class="mt-5 border-t border-border pt-4">
            <h3 class="text-sm font-bold">Log de sincronização</h3>
            @if($blingLogs->isEmpty())
                <p class="mt-2 text-xs text-muted-foreground">Nenhuma sincronização ainda. Use os botões acima — em modo teste, o envio aparece aqui como simulado.</p>
            @else
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-border text-muted-foreground">
                                <th class="py-2 pr-3 font-bold">Quando</th>
                                <th class="py-2 pr-3 font-bold">Tipo</th>
                                <th class="py-2 pr-3 font-bold">Registro</th>
                                <th class="py-2 pr-3 font-bold">Situação</th>
                                <th class="hidden py-2 pr-3 font-bold lg:table-cell">Detalhe</th>
                                <th class="py-2 text-right font-bold">Ação</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach($blingLogs as $log)
                                <tr>
                                    <td class="py-2.5 pr-3 tabular-nums">{{ $log->created_at->timezone(config('pos.timezone'))->format('d/m H:i') }}</td>
                                    <td class="py-2.5 pr-3 font-semibold">{{ $log->kindLabel() }}</td>
                                    <td class="py-2.5 pr-3">{{ $log->reference }}</td>
                                    <td class="py-2.5 pr-3">
                                        <span class="rounded-[8px] px-2 py-0.5 text-[11px] font-extrabold {{ $log->status === 'ok' ? 'bg-success/15 text-success-text' : ($log->status === 'erro' ? 'bg-destructive/10 text-destructive' : 'bg-warning/15 text-warning-text') }}">{{ $log->statusLabel() }}</span>
                                    </td>
                                    <td class="hidden max-w-[320px] py-2.5 pr-3 text-muted-foreground lg:table-cell">{{ $log->message }}</td>
                                    <td class="py-2.5 text-right">
                                        @if($log->status !== 'ok')
                                            <form method="POST" action="{{ route('integrations.bling.retry', $log) }}">
                                                @csrf
                                                <button type="submit" class="font-bold text-primary-text hover:underline">Reprocessar</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Tokens de API --}}
        <section class="rounded-[6px] border border-border bg-card p-6 shadow-soft space-y-4">
            <h2 class="text-base font-bold tracking-tight">Tokens de API por escopo</h2>
            <form method="POST" action="{{ route('integrations.tokens.create') }}" class="space-y-3">
                @csrf
                <div>
                    <label for="tk_name" class="block text-sm font-semibold">Nome da integração</label>
                    <input id="tk_name" name="name" required placeholder="Ex.: Conector Bling / Planilha" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                </div>
                <div>
                    <div class="text-xs font-bold">Escopos permitidos</div>
                    <div class="mt-1.5 flex flex-wrap gap-2">
                        @foreach($availableScopes as $scope)
                            <label class="inline-flex items-center gap-1.5 rounded-[8px] border border-border bg-background px-3 py-1 text-[11px] font-semibold">
                                <input type="checkbox" name="scopes[]" value="{{ $scope }}" checked>
                                {{ $scope }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <button type="submit" class="h-10 rounded-[8px] bg-primary px-4 text-sm font-semibold text-primary-foreground">Gerar token</button>
            </form>

            <div class="border-t border-border pt-4">
                @if($tokens->isEmpty())
                    <p class="text-xs text-muted-foreground">Nenhum token criado ainda.</p>
                @else
                    <ul class="divide-y divide-border text-xs">
                        @foreach($tokens as $tk)
                            <li class="flex items-center justify-between py-2.5">
                                <div>
                                    <div class="font-bold">{{ $tk->name }} <code class="text-muted-foreground">{{ $tk->prefix }}...</code></div>
                                    <div class="text-[11px] text-muted-foreground">
                                        {{ implode(', ', $tk->scopes) }} · {{ $tk->revoked_at ? 'Revogado' : 'Ativo' }}
                                    </div>
                                </div>
                                @if(! $tk->revoked_at)
                                    <form method="POST" action="{{ route('integrations.tokens.revoke', $tk) }}" data-confirm="Revogar este token?" data-confirm-text="Integrações que usam este token param de funcionar na hora." data-confirm-label="Revogar" data-confirm-tone="danger">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-[8px] border border-destructive/40 px-2.5 py-1 text-sm font-semibold text-destructive">Revogar</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        {{-- Webhooks assinados --}}
        <section class="rounded-[6px] border border-border bg-card p-6 shadow-soft space-y-4">
            <h2 class="text-base font-bold tracking-tight">Webhooks assinados (HMAC-SHA256)</h2>
            <form method="POST" action="{{ route('integrations.webhooks.create') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="wh_name" class="block text-sm font-semibold">Nome</label>
                        <input id="wh_name" name="name" required placeholder="Ex.: ERP / n8n" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                    </div>
                    <div>
                        <label for="wh_url" class="block text-sm font-semibold">URL destino (HTTPS)</label>
                        <input id="wh_url" name="url" type="url" required placeholder="https://seu-sistema.test/webhook" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach($availableEvents as $ev)
                        <label class="inline-flex items-center gap-1.5 rounded-[8px] border border-border bg-background px-3 py-1 text-[11px] font-semibold">
                            <input type="checkbox" name="events[]" value="{{ $ev }}" checked>
                            {{ $ev }}
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="h-10 rounded-[8px] bg-primary px-4 text-sm font-semibold text-primary-foreground">Cadastrar webhook</button>
            </form>

            <div class="border-t border-border pt-4">
                @if($webhooks->isEmpty())
                    <p class="text-xs text-muted-foreground">Nenhum webhook cadastrado.</p>
                @else
                    <ul class="divide-y divide-border text-xs">
                        @foreach($webhooks as $wh)
                            <li class="flex items-center justify-between py-2.5">
                                <div class="min-w-0">
                                    <div class="font-bold">{{ $wh->name }}</div>
                                    <div class="truncate text-[11px] text-muted-foreground">{{ $wh->url }} · {{ implode(', ', $wh->events ?? []) }}</div>
                                </div>
                                <form method="POST" action="{{ route('integrations.webhooks.delete', $wh) }}" data-confirm="Excluir este webhook?" data-confirm-text="O endereço deixa de receber eventos. O histórico de entregas é mantido." data-confirm-label="Excluir" data-confirm-tone="danger">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-[8px] border border-destructive/40 px-2.5 py-1 text-sm font-semibold text-destructive">Remover</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>

    {{-- Log de entregas de webhook --}}
    <section class="rounded-[6px] border border-border bg-card p-6 shadow-soft">
        <h2 class="text-base font-bold tracking-tight">Log de entregas de webhook</h2>
        @if($deliveries->isEmpty())
            <p class="mt-2 text-xs text-muted-foreground">Nenhuma entrega registrada ainda. Assim que ocorrer uma venda, fechamento ou estoque baixo, os disparos aparecem aqui.</p>
        @else
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-border text-muted-foreground">
                            <th class="py-2 pr-3 font-bold">Evento</th>
                            <th class="py-2 pr-3 font-bold">Destino</th>
                            <th class="py-2 pr-3 font-bold">Status</th>
                            <th class="py-2 pr-3 font-bold">HTTP / Tentativas</th>
                            <th class="py-2 text-right font-bold">Ação</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($deliveries as $d)
                            <tr>
                                <td class="py-2.5 pr-3 font-bold">{{ $d->event_name }}</td>
                                <td class="py-2.5 pr-3 text-muted-foreground">{{ $d->webhook->name ?? '-' }}</td>
                                <td class="py-2.5 pr-3">
                                    @if($d->status === 'delivered')
                                        <span class="key-badge key-paid"><x-icon name="check" class="h-3.5 w-3.5" />{{ $d->status }}</span>
                                    @elseif($d->status === 'failed')
                                        <span class="key-badge key-error"><x-icon name="x" class="h-3.5 w-3.5" />{{ $d->status }}</span>
                                    @else
                                        <span class="key-badge key-pending"><x-icon name="clock" class="h-3.5 w-3.5" />{{ $d->status }}</span>
                                    @endif
                                </td>
                                <td class="py-2.5 pr-3">{{ $d->http_status ?? '—' }} · {{ $d->attempts }}×</td>
                                <td class="py-2.5 text-right">
                                    <form method="POST" action="{{ route('integrations.deliveries.retry', $d) }}">
                                        @csrf
                                        <button type="submit" class="font-bold text-primary-text hover:underline">Reenviar</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
