{{-- Praça F4 · Estoque --}}
<section id="estoque" data-tape-section class="scroll-mt-16 bg-counter px-4 py-16 sm:px-6 lg:px-8 lg:py-20" aria-labelledby="h-estoque">
    <div class="mx-auto max-w-6xl">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="font-mono text-xs font-semibold tracking-[0.1em] text-counter-amber-hi uppercase">F4 · {{ __('landing.nav.estoque') }}</p>
                <h2 id="h-estoque" class="mt-2 max-w-2xl text-2xl leading-tight font-extrabold tracking-tight text-counter-ink sm:text-3xl">{{ __('landing.estoque.title') }}</h2>
            </div>
            <p class="max-w-lg text-sm leading-relaxed text-counter-muted">{{ __('landing.estoque.text') }}</p>
        </div>

        <div class="counter-screen-frame mt-8 overflow-hidden rounded-[12px] p-3 sm:p-4">
            <img src="/landing/estoque.webp" alt="{{ __('landing.estoque.img_alt') }}" width="1495" height="525" loading="lazy" decoding="async" class="{{ $shot }}">
        </div>

        <div class="mt-8 grid items-center gap-6 md:grid-cols-[minmax(0,260px)_minmax(0,1fr)]">
            <div class="counter-screen-frame overflow-hidden rounded-[10px] p-2.5">
                <img src="/landing/estoque-entrada.webp" alt="{{ __('landing.estoque.adjust_alt') }}" width="540" height="540" loading="lazy" decoding="async" class="{{ $shot }}">
            </div>
            <div class="max-w-xl">
                <h3 class="text-lg font-extrabold tracking-tight text-counter-ink">{{ __('landing.estoque.adjust_title') }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-counter-muted">{{ __('landing.estoque.adjust_text') }}</p>
            </div>
        </div>
    </div>
</section>
