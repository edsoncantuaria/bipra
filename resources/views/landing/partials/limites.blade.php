{{-- Limites honestos do balcão --}}
<section id="limites" data-tape-section class="scroll-mt-16 border-t border-counter-border bg-counter px-4 py-16 sm:px-6 lg:px-8 lg:py-20" aria-labelledby="h-limites">
    <div class="mx-auto max-w-6xl">
        <p class="font-mono text-xs font-semibold tracking-[0.1em] text-counter-amber-hi uppercase">{{ __('landing.nav.limites') }}</p>
        <h2 id="h-limites" class="mt-2 text-2xl leading-tight font-extrabold tracking-tight text-counter-ink sm:text-3xl">{{ __('landing.limites.title') }}</h2>
        <p class="mt-2 text-sm text-counter-muted">{{ __('landing.limites.text') }}</p>

        <div class="mt-8 grid gap-8 xl:grid-cols-[minmax(0,1fr)_300px]">
            <dl class="divide-y divide-dashed divide-counter-border border-y border-dashed border-counter-border">
                @foreach(__('landing.limites.rows') as $r)
                    <div class="grid gap-1 py-4 sm:grid-cols-[170px_1fr] sm:gap-6">
                        <dt class="flex items-start gap-2 text-sm font-bold text-counter-ink">
                            <x-icon name="x" class="mt-0.5 h-4 w-4 shrink-0 text-counter-amber-hi" />
                            <span>{{ $r['k'] }}</span>
                        </dt>
                        <dd class="text-sm leading-relaxed text-counter-muted">{{ $r['v'] }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="self-start rounded-[10px] border border-dashed border-counter-border bg-counter-surface p-5">
                <h3 class="flex items-center gap-2 text-sm font-extrabold text-counter-ink">
                    <x-icon name="check" class="h-4 w-4 shrink-0 text-counter-amber-hi" />
                    <span>{{ __('landing.limites.own_title') }}</span>
                </h3>
                <p class="mt-2 text-xs leading-relaxed text-counter-muted">{{ __('landing.limites.own_text') }}</p>
            </div>
        </div>
    </div>
</section>
