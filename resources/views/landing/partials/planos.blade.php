{{-- Planos / como contratar (sem preço inventado) --}}
<section id="planos" class="scroll-mt-16 border-t border-counter-border bg-counter-surface px-4 py-14 sm:px-6 lg:px-8" aria-labelledby="h-planos">
    <div class="mx-auto flex max-w-6xl flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
        <div class="max-w-2xl">
            <p class="font-mono text-xs font-semibold tracking-[0.1em] text-counter-amber-hi uppercase">{{ __('landing.quick.planos') }}</p>
            <h2 id="h-planos" class="mt-2 text-2xl font-extrabold tracking-tight text-counter-ink sm:text-3xl">{{ __('landing.planos.title') }}</h2>
            <p class="mt-2.5 text-sm leading-relaxed text-counter-muted">{{ __('landing.planos.text') }}</p>
            <p class="mt-2 font-mono text-[11.5px] text-counter-muted">{{ __('landing.planos.note') }}</p>
        </div>
        <div class="flex shrink-0 flex-wrap gap-3">
            <a href="https://edsondev.com.br" target="_blank" rel="noopener" class="{{ $btnGhost }}">{{ __('landing.planos.primary') }}</a>
            <a href="{{ route('register') }}" class="{{ $btnPrimary }}">{{ __('landing.planos.secondary') }}</a>
        </div>
    </div>
</section>
