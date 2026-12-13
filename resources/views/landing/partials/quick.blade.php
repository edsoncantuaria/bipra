{{-- Faixa técnica de atalhos diretos para as rotas reais (preserva estrutura de navegação de testes) --}}
<div class="border-y border-counter-border bg-counter-surface">
    <nav class="mx-auto grid max-w-6xl grid-cols-2 divide-y divide-counter-border sm:divide-y-0 lg:grid-cols-4 lg:divide-x" aria-label="Conheça o sistema">
        <a href="#como" class="flex flex-col gap-0.5 bg-counter-surface px-4 py-3.5 transition-colors hover:bg-counter-key lg:px-6">
            <strong class="text-[13.5px] font-extrabold text-counter-ink">{{ __('landing.quick.como') }}</strong>
            <span class="text-[12.5px] leading-snug text-counter-muted">{{ __('landing.quick.como_sub') }}</span>
        </a>
        <a href="{{ route('cash.index') }}" class="flex flex-col gap-0.5 bg-counter-surface px-4 py-3.5 transition-colors hover:bg-counter-key lg:px-6">
            <strong class="text-[13.5px] font-extrabold text-counter-ink">{{ __('landing.quick.fechar') }}</strong>
            <span class="text-[12.5px] leading-snug text-counter-muted">{{ __('landing.quick.fechar_sub') }}</span>
        </a>
        <a href="{{ route('products.index') }}" class="flex flex-col gap-0.5 bg-counter-surface px-4 py-3.5 transition-colors hover:bg-counter-key lg:px-6">
            <strong class="text-[13.5px] font-extrabold text-counter-ink">{{ __('landing.quick.estoque') }}</strong>
            <span class="text-[12.5px] leading-snug text-counter-muted">{{ __('landing.quick.estoque_sub') }}</span>
        </a>
        <a href="#planos" class="flex flex-col gap-0.5 bg-counter-surface px-4 py-3.5 transition-colors hover:bg-counter-key lg:px-6">
            <strong class="text-[13.5px] font-extrabold text-counter-ink">{{ __('landing.quick.planos') }}</strong>
            <span class="text-[12.5px] leading-snug text-counter-muted">{{ __('landing.quick.planos_sub') }}</span>
        </a>
    </nav>
</div>
