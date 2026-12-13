@php $tz = config('pos.timezone'); @endphp

<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-[20px] font-extrabold tracking-tight">
            @if($active) Caixa do dia · Turno #{{ $active->code }} @else Caixa @endif
        </h1>
        <p class="mt-1 text-sm font-medium text-muted-foreground">
            {{ auth()->user()->store->name }} · Operador {{ auth()->user()->name }}@if($active) · Aberto às {{ $active->opened_at?->timezone($tz)->format('H:i') }}@endif
        </p>
        <i class="fillet mt-2" style="width:48px" aria-hidden="true"></i>
    </div>
    @if($active)
        <a href="{{ route('pos.index') }}" class="inline-flex h-11 items-center rounded-[6px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Voltar à venda rápida</a>
    @endif
</div>
