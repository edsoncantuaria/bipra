{{-- Fechamento: o cupom serrilhado da primeira venda saindo da fenda da registradora --}}
<section class="border-t border-counter-border bg-counter px-4 py-16 sm:px-6 lg:px-8 lg:py-20" aria-labelledby="h-cta">
    <div class="mx-auto max-w-md">
        <div class="tape-slot" aria-hidden="true"></div>
        <div class="thermal-tape mx-3 -mt-1.5 rounded-b-[2px] px-6 pt-7 pb-8 font-mono text-[13px] leading-6">
            <h2 id="h-cta" class="text-center font-sans text-lg font-extrabold tracking-tight text-tape-ink">{{ __('landing.cta.title') }}</h2>
            <div class="my-3.5 border-t border-dashed border-tape-muted/50"></div>
            @foreach(__('landing.cta.lines') as $l)
                <div class="flex items-baseline justify-between gap-4 py-0.5">
                    <span class="text-tape-muted">{{ $l['k'] }}</span>
                    <span class="text-right font-semibold text-tape-ink">{{ $l['v'] }}</span>
                </div>
            @endforeach
            <div class="my-3.5 border-t border-dashed border-tape-muted/50"></div>
            <div class="flex items-baseline justify-between text-base font-bold text-tape-ink">
                <span>{{ __('landing.cta.total_k') }}</span>
                <span class="uppercase">{{ __('landing.cta.total_v') }}</span>
            </div>
            <a href="{{ route('register') }}" class="mt-6 inline-flex h-12 w-full items-center justify-center rounded-[8px] bg-counter px-5 font-sans text-sm font-extrabold text-counter-amber hover:bg-counter-key">
                {{ __('landing.common.register') }}
            </a>
            <p class="mt-3 text-center font-sans text-xs text-tape-muted">{{ __('landing.cta.note') }}</p>
        </div>
    </div>
</section>
