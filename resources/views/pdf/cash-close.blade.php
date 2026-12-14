<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #171410; margin: 0; padding: 24px; }
        .head { border-bottom: 3px solid #E8B653; padding-bottom: 12px; margin-bottom: 16px; }
        h1 { margin: 0; font-size: 20px; color: #14110D; }
        .meta { color: #5C5546; font-size: 11px; margin-top: 4px; }
        h2 { font-size: 13px; margin: 20px 0 6px; color: #14110D; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { padding: 8px 6px; border-bottom: 1px solid #E4DCC8; text-align: left; }
        th { font-size: 11px; color: #5C5546; }
        .r { text-align: right; }
        .tot { margin-top: 16px; width: 300px; margin-left: auto; }
        .tot td { border: none; padding: 4px 0; }
        .grand { font-size: 16px; font-weight: bold; color: #8A5A00; border-top: 2px solid #14110D !important; padding-top: 8px !important; }
        .notice { margin-top: 28px; padding: 10px; background: #F5EFE4; border: 1px solid #E4DCC8; text-align: center; font-size: 11px; color: #5C5546; }
    </style>
</head>
<body>
@php
    use App\Domain\Support\AmountInWords;
    use App\Domain\Support\Money;
    $tz = config('pos.timezone');
    $closed = ! $register->isOpen();
    $expected = $closed ? (array) $register->expected_by_method : $summary['expected_by_method'];
    $counted = $closed ? (array) $register->counted_by_method : [];
@endphp
    <div class="head">
        <h1>{{ $register->store->name }}</h1>
        <div class="meta">
            {{ $closed ? 'Fechamento de caixa (Z)' : 'Parcial de caixa (X)' }} · Turno #{{ $register->code }}
            @if($register->store->document) · {{ $register->store->document }} @endif
            · {{ $register->store->city }}
        </div>
        <div class="meta">
            Aberto {{ $register->opened_at?->timezone($tz)->format('d/m/Y H:i') }} por {{ $register->openedBy->name ?? '-' }}
            @if($closed) · Fechado {{ $register->closed_at?->timezone($tz)->format('d/m/Y H:i') }} por {{ $register->closedBy->name ?? '-' }} @endif
        </div>
    </div>

    <h2>Conferência por forma de pagamento</h2>
    <table>
        <thead>
            <tr>
                <th>Forma</th>
                <th class="r">Esperado</th>
                @if($closed)<th class="r">Contado</th><th class="r">Diferença</th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach($paymentMethods as $key => $label)
                @php $exp = (int) ($expected[$key] ?? 0); $cnt = (int) ($counted[$key] ?? 0); @endphp
                <tr>
                    <td>{{ $label }}@if($key === 'cash') (inclui fundo de troco)@endif</td>
                    <td class="r">{{ Money::format($exp) }}</td>
                    @if($closed)
                        <td class="r">{{ Money::format($cnt) }}</td>
                        <td class="r"><strong>{{ Money::format($cnt - $exp) }}</strong></td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="tot">
        <tr><td>Fundo de troco</td><td class="r">{{ Money::format($summary['opening_float_cents']) }}</td></tr>
        <tr><td>Vendido ({{ $summary['sales_count'] }} venda(s))</td><td class="r">{{ Money::format($summary['gross_sales_cents']) }}</td></tr>
        <tr><td>Recebido no turno</td><td class="r">{{ Money::format($summary['received_total_cents']) }}</td></tr>
        <tr><td>Sangrias</td><td class="r">-{{ Money::format($summary['withdrawals_cents'], false) }}</td></tr>
        <tr><td>Suprimentos</td><td class="r">+{{ Money::format($summary['supplies_cents'], false) }}</td></tr>
        @if($closed)
            <tr><td class="grand">Diferença</td><td class="r grand">{{ Money::format((int) $register->difference_cents) }}</td></tr>
        @else
            <tr><td class="grand">Esperado na gaveta</td><td class="r grand">{{ Money::format($summary['expected_cash_cents']) }}</td></tr>
        @endif
    </table>

    @if($closed)
        <p>Contado em dinheiro: <strong>{{ Money::format((int) $register->counted_cash_cents) }}</strong>
            ({{ AmountInWords::fromCents((int) $register->counted_cash_cents) }}).</p>
        @if($register->difference_reason)<p>Justificativa da diferença: {{ $register->difference_reason }}</p>@endif
        @if($register->notes)<p>Observações: {{ $register->notes }}</p>@endif
    @endif

    @if($movements->isNotEmpty())
        <h2>Sangrias e suprimentos</h2>
        <table>
            <thead><tr><th>Hora</th><th>Tipo</th><th>Motivo</th><th>Operador</th><th class="r">Valor</th></tr></thead>
            <tbody>
                @foreach($movements as $m)
                    <tr>
                        <td>{{ $m->created_at?->timezone($tz)->format('d/m H:i') }}</td>
                        <td>{{ $m->type === 'withdrawal' ? 'Sangria' : 'Suprimento' }}</td>
                        <td>{{ $m->reason }}@if($m->destination_or_origin) · {{ $m->destination_or_origin }}@endif</td>
                        <td>{{ $m->user->name ?? '-' }}</td>
                        <td class="r">{{ $m->type === 'withdrawal' ? '-' : '+' }}{{ Money::format($m->amount_cents, false) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="notice">Comprovante interno de caixa — não é documento fiscal.</div>
</body>
</html>
