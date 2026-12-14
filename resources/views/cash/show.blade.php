@extends('layouts.app')

@section('title', 'Turno #'.$register->code.' · Caixa · Bipra')

@section('content')
@php
    use App\Domain\Support\AmountInWords;
    use App\Domain\Support\Money;
    $tz = config('pos.timezone');
    $closed = ! $register->isOpen();
    $expected = $closed ? (array) $register->expected_by_method : $summary['expected_by_method'];
    $counted = $closed ? (array) $register->counted_by_method : [];
@endphp
<div class="mx-auto max-w-[1240px] space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-[20px] font-extrabold tracking-tight">
                {{ $closed ? 'Fechamento do turno' : 'Parcial do turno' }} #{{ $register->code }}
            </h1>
            <p class="mt-1 text-sm font-medium text-muted-foreground">
                {{ $register->store->name }} · Aberto {{ $register->opened_at?->timezone($tz)->format('d/m/Y H:i') }} por {{ $register->openedBy->name ?? '-' }}
                @if($closed)
                    · Fechado {{ $register->closed_at?->timezone($tz)->format('d/m/Y H:i') }} por {{ $register->closedBy->name ?? '-' }}
                @endif
            </p>
            <i class="fillet mt-2" style="width:48px" aria-hidden="true"></i>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('cash.index') }}" class="inline-flex h-11 items-center rounded-[6px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Voltar ao caixa</a>
            <a href="{{ route('cash.thermal', ['register' => $register, 'w' => 80]) }}" target="_blank" class="inline-flex h-11 items-center rounded-[6px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Imprimir 80&nbsp;mm</a>
            <a href="{{ route('cash.thermal', ['register' => $register, 'w' => 58]) }}" target="_blank" class="inline-flex h-11 items-center rounded-[6px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">58&nbsp;mm</a>
            <a href="{{ route('cash.pdf', $register) }}" target="_blank" class="inline-flex h-11 items-center rounded-[6px] bg-primary px-4 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">Baixar PDF</a>
        </div>
    </div>

    {{-- Conferência: esperado x contado por forma de pagamento --}}
    <section class="rounded-[6px] border border-border bg-card shadow-soft" aria-label="Conferência do turno">
        <div class="flex flex-wrap items-center justify-between gap-2 px-[22px] pt-4">
            <h2 class="text-[15.5px] font-extrabold">Conferência por forma de pagamento</h2>
            @if($closed)
                <span class="rounded-[8px] px-2.5 py-1 text-xs font-extrabold {{ (int) $register->difference_cents === 0 ? 'bg-success/15 text-success-text' : 'bg-destructive/10 text-destructive' }}">
                    Diferença {{ Money::format((int) $register->difference_cents) }}
                </span>
            @else
                <span class="rounded-[8px] bg-warning/15 px-2.5 py-1 text-xs font-extrabold text-warning-text">Turno aberto · parcial</span>
            @endif
        </div>
        <div class="overflow-x-auto px-[22px] pb-4 pt-2">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-border text-xs text-muted-foreground">
                        <th class="py-2 pr-3 font-bold">Forma</th>
                        <th class="py-2 pr-3 text-right font-bold">Esperado</th>
                        @if($closed)
                            <th class="py-2 pr-3 text-right font-bold">Contado</th>
                            <th class="py-2 text-right font-bold">Diferença</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach($paymentMethods as $key => $label)
                        @php
                            $exp = (int) ($expected[$key] ?? 0);
                            $cnt = (int) ($counted[$key] ?? 0);
                            $diff = $cnt - $exp;
                        @endphp
                        <tr>
                            <td class="py-2.5 pr-3 font-semibold">{{ $label }}@if($key === 'cash') <span class="text-[12px] font-medium text-muted-foreground">(inclui fundo de troco)</span>@endif</td>
                            <td class="py-2.5 pr-3 text-right tabular-nums">{{ Money::format($exp) }}</td>
                            @if($closed)
                                <td class="py-2.5 pr-3 text-right tabular-nums">{{ Money::format($cnt) }}</td>
                                <td class="py-2.5 text-right font-bold tabular-nums {{ $diff === 0 ? 'text-success' : 'text-destructive' }}">{{ Money::format($diff) }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if($closed)
                <p class="mt-3 text-[13px] text-muted-foreground">
                    Contado em dinheiro: <strong class="text-foreground">{{ Money::format((int) $register->counted_cash_cents) }}</strong>
                    ({{ AmountInWords::fromCents((int) $register->counted_cash_cents) }}).
                    @if($register->difference_reason)
                        Justificativa da diferença: {{ $register->difference_reason }}
                    @endif
                </p>
                @if($register->notes)
                    <p class="mt-1 text-[13px] text-muted-foreground">Observações: {{ $register->notes }}</p>
                @endif
            @endif
        </div>
    </section>

    <div class="grid gap-4 lg:grid-cols-2">
        {{-- Resumo do turno --}}
        <section class="rounded-[6px] border border-border bg-card px-[22px] py-4 shadow-soft" aria-label="Resumo do turno">
            <h2 class="text-[15.5px] font-extrabold">Resumo do turno</h2>
            <dl class="mt-2 text-sm">
                <div class="flex items-center justify-between border-b border-border py-2.5"><dt>Fundo de troco</dt><dd class="font-bold tabular-nums">{{ Money::format($summary['opening_float_cents']) }}</dd></div>
                <div class="flex items-center justify-between border-b border-border py-2.5"><dt>Vendido · {{ $summary['sales_count'] }} venda(s){{ $summary['cancelled_count'] > 0 ? ', '.$summary['cancelled_count'].' cancelada(s)' : '' }}</dt><dd class="font-bold tabular-nums">{{ Money::format($summary['gross_sales_cents']) }}</dd></div>
                <div class="flex items-center justify-between border-b border-border py-2.5"><dt>Recebido no turno</dt><dd class="font-bold tabular-nums">{{ Money::format($summary['received_total_cents']) }}</dd></div>
                @if($summary['discounts_cents'] > 0)
                    <div class="flex items-center justify-between border-b border-border py-2.5"><dt>Descontos</dt><dd class="font-bold tabular-nums">−{{ Money::format($summary['discounts_cents'], false) }}</dd></div>
                @endif
                <div class="flex items-center justify-between border-b border-border py-2.5"><dt>Sangrias</dt><dd class="font-bold tabular-nums">−{{ Money::format($summary['withdrawals_cents'], false) }}</dd></div>
                <div class="flex items-center justify-between border-b border-border py-2.5"><dt>Suprimentos</dt><dd class="font-bold tabular-nums">+{{ Money::format($summary['supplies_cents'], false) }}</dd></div>
                @if($summary['partial_balance_cents'] > 0)
                    <div class="flex items-center justify-between border-b border-border py-2.5"><dt>Resto a receber (parciais)</dt><dd class="font-bold tabular-nums text-warning-text">{{ Money::format($summary['partial_balance_cents']) }}</dd></div>
                @endif
                <div class="flex items-center justify-between py-2.5"><dt class="font-bold">Esperado na gaveta</dt><dd class="font-extrabold tabular-nums">{{ Money::format($summary['expected_cash_cents']) }}</dd></div>
            </dl>
        </section>

        {{-- Movimentações --}}
        <section class="rounded-[6px] border border-border bg-card px-[22px] py-4 shadow-soft" aria-label="Movimentações do turno">
            <h2 class="text-[15.5px] font-extrabold">Sangrias e suprimentos</h2>
            @if($movements->isEmpty())
                <p class="mt-3 text-sm text-muted-foreground">Nenhuma movimentação neste turno.</p>
            @else
                <ul class="mt-2 divide-y divide-border text-sm">
                    @foreach($movements as $m)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <span>
                                <strong>{{ $m->type === 'withdrawal' ? 'Sangria' : 'Suprimento' }}</strong>
                                · {{ $m->reason }}
                                <span class="block text-[12px] text-muted-foreground">{{ $m->created_at?->timezone($tz)->format('d/m H:i') }} · {{ $m->user->name ?? '-' }}@if($m->destination_or_origin) · {{ $m->destination_or_origin }}@endif</span>
                            </span>
                            <strong class="tabular-nums {{ $m->type === 'withdrawal' ? 'text-destructive' : 'text-success' }}">{{ $m->type === 'withdrawal' ? '−' : '+' }}{{ Money::format($m->amount_cents, false) }}</strong>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    {{-- Vendas do turno --}}
    <section class="rounded-[6px] border border-border bg-card px-[22px] py-4 shadow-soft" aria-label="Vendas do turno">
        <h2 class="text-[15.5px] font-extrabold">Vendas do turno</h2>
        @if($sales->isEmpty())
            <p class="mt-3 text-sm text-muted-foreground">Nenhuma venda neste turno.</p>
        @else
            <div class="mt-2 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-border text-xs text-muted-foreground">
                            <th class="py-2 pr-3 font-bold">Recibo</th>
                            <th class="py-2 pr-3 font-bold">Hora</th>
                            <th class="py-2 pr-3 font-bold">Cliente</th>
                            <th class="py-2 pr-3 font-bold">Situação</th>
                            <th class="py-2 text-right font-bold">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($sales as $sale)
                            <tr>
                                <td class="py-2.5 pr-3"><a href="{{ route('receipts.show', $sale) }}" class="font-mono font-bold text-primary-text hover:underline">{{ $sale->formattedCode() }}</a></td>
                                <td class="py-2.5 pr-3 tabular-nums">{{ \Illuminate\Support\Carbon::parse($sale->sold_at)->timezone($tz)->format('H:i') }}</td>
                                <td class="py-2.5 pr-3">{{ $sale->customer_name ?: '—' }}</td>
                                <td class="py-2.5 pr-3">{{ $sale->statusLabel() }}</td>
                                <td class="py-2.5 text-right font-bold tabular-nums">{{ Money::format($sale->total_cents) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <p class="mt-3 text-[12.5px] text-muted-foreground">Fechamento imutável: turno fechado não reabre nem aceita movimentação.</p>
    </section>
</div>
@endsection
