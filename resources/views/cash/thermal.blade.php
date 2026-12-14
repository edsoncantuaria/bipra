<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>{{ $register->isOpen() ? 'Parcial' : 'Fechamento' }} do turno #{{ $register->code }}</title>
    <style>
        @page { margin: 2mm; size: {{ $widthMm }}mm auto; }
        body { font-family: ui-monospace, 'Courier New', monospace; font-size: {{ $widthMm <= 58 ? '11px' : '12px' }}; width: {{ $widthMm }}mm; margin: 0 auto; padding: 8px; color: #111; background: #fff; }
        .c { text-align: center; }
        .hr { border-top: 1px dashed #111; margin: 6px 0; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        .bold { font-weight: 700; }
        .no-print { margin-top: 14px; text-align: center; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
@php
    use App\Domain\Support\Money;
    $tz = config('pos.timezone');
    $closed = ! $register->isOpen();
    $expected = $closed ? (array) $register->expected_by_method : $summary['expected_by_method'];
    $counted = $closed ? (array) $register->counted_by_method : [];
@endphp
    <div class="c bold">{{ mb_strtoupper($register->store->name) }}</div>
    @if($register->store->document)<div class="c">{{ $register->store->document }}</div>@endif
    <div class="c">{{ $register->store->city }}</div>
    <div class="hr"></div>
    <div class="c bold">{{ $closed ? 'FECHAMENTO DE CAIXA (Z)' : 'PARCIAL DE CAIXA (X)' }}</div>
    <div class="row"><span class="bold">TURNO #{{ $register->code }}</span><span>{{ now()->timezone($tz)->format('d/m/Y H:i') }}</span></div>
    <div>ABERTO: {{ $register->opened_at?->timezone($tz)->format('d/m/Y H:i') }} · {{ $register->openedBy->name ?? '-' }}</div>
    @if($closed)
        <div>FECHADO: {{ $register->closed_at?->timezone($tz)->format('d/m/Y H:i') }} · {{ $register->closedBy->name ?? '-' }}</div>
    @endif
    <div class="hr"></div>
    <div class="row"><span>FUNDO DE TROCO</span><span>{{ Money::format($summary['opening_float_cents']) }}</span></div>
    <div class="row"><span>VENDIDO ({{ $summary['sales_count'] }} VENDA(S))</span><span>{{ Money::format($summary['gross_sales_cents']) }}</span></div>
    <div class="row"><span>RECEBIDO NO TURNO</span><span>{{ Money::format($summary['received_total_cents']) }}</span></div>
    @if($summary['cancelled_count'] > 0)
        <div class="row"><span>CANCELADAS</span><span>{{ $summary['cancelled_count'] }}</span></div>
    @endif
    <div class="row"><span>SANGRIAS</span><span>-{{ Money::format($summary['withdrawals_cents'], false) }}</span></div>
    <div class="row"><span>SUPRIMENTOS</span><span>+{{ Money::format($summary['supplies_cents'], false) }}</span></div>
    <div class="hr"></div>
    <div class="bold">CONFERÊNCIA POR FORMA</div>
    @foreach($paymentMethods as $key => $label)
        <div class="row"><span>{{ mb_strtoupper($label) }} ESPERADO</span><span>{{ Money::format((int) ($expected[$key] ?? 0)) }}</span></div>
        @if($closed)
            <div class="row"><span>{{ mb_strtoupper($label) }} CONTADO</span><span>{{ Money::format((int) ($counted[$key] ?? 0)) }}</span></div>
        @endif
    @endforeach
    <div class="hr"></div>
    @if($closed)
        <div class="row bold"><span>DIFERENÇA</span><span>{{ Money::format((int) $register->difference_cents) }}</span></div>
        @if($register->difference_reason)<div>MOTIVO: {{ $register->difference_reason }}</div>@endif
        @if($register->notes)<div>OBS: {{ $register->notes }}</div>@endif
    @else
        <div class="row bold"><span>ESPERADO NA GAVETA</span><span>{{ Money::format($summary['expected_cash_cents']) }}</span></div>
        <div class="c">PARCIAL — TURNO AINDA ABERTO</div>
    @endif
    @if($movements->isNotEmpty())
        <div class="hr"></div>
        <div class="bold">MOVIMENTAÇÕES</div>
        @foreach($movements as $m)
            <div class="row"><span>{{ $m->type === 'withdrawal' ? 'SANGRIA' : 'SUPRIMENTO' }} · {{ $m->reason }}</span><span>{{ $m->type === 'withdrawal' ? '-' : '+' }}{{ Money::format($m->amount_cents, false) }}</span></div>
        @endforeach
    @endif
    <div class="hr"></div>
    <div class="c bold">COMPROVANTE INTERNO DE CAIXA</div>
    <div class="c">NÃO É DOCUMENTO FISCAL</div>

    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 16px;font-weight:700;cursor:pointer">Imprimir agora</button>
    </div>
</body>
</html>
