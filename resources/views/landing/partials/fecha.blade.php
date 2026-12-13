{{-- Praça F2 · Fecha: contagem da gaveta + fita Z creme serrilhada saindo do balcão --}}
<section id="fecha" data-tape-section class="scroll-mt-16 bg-counter px-4 py-16 sm:px-6 lg:px-8 lg:py-20" aria-labelledby="h-fecha">
    <div class="mx-auto max-w-6xl">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="font-mono text-xs font-semibold tracking-[0.1em] text-counter-amber-hi uppercase">F2 · {{ __('landing.nav.fecha') }}</p>
                <h2 id="h-fecha" class="mt-2 max-w-2xl text-2xl leading-tight font-extrabold tracking-tight text-counter-ink sm:text-3xl">{{ __('landing.fecha.title') }}</h2>
            </div>
            <p class="max-w-lg text-sm leading-relaxed text-counter-muted">{{ __('landing.fecha.text') }}</p>
        </div>

        {{-- Régua sequencial do turno (trilho corrido, não grade de cards) --}}
        <ol class="mt-8 grid gap-5 border-y border-dashed border-counter-border py-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach(__('landing.fecha.steps') as $i => $s)
                <li class="flex gap-3">
                    <span class="font-mono text-sm font-bold text-counter-amber-hi tabular-nums">{{ sprintf('%02d', $i + 1) }}</span>
                    <div>
                        <h3 class="text-sm font-extrabold text-counter-ink">{{ $s['title'] }}</h3>
                        <p class="mt-1 text-xs leading-relaxed text-counter-muted">{{ $s['text'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>

        {{-- Bancada de conferência + fita Z serrilhada creme --}}
        <div class="mt-10 grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="counter-screen-frame overflow-hidden rounded-[12px] p-3 sm:p-4">
                <img src="/landing/caixa-conferencia.webp" alt="{{ __('landing.fecha.conf_alt') }}" width="935" height="740" loading="lazy" decoding="async" class="{{ $shot }}">
            </div>

            <div class="mx-auto w-full max-w-[320px]">
                <div class="tape-slot" aria-hidden="true"></div>
                <div class="thermal-tape mx-3 -mt-1.5 rounded-b-[2px] px-3.5 pt-4 pb-5">
                    <p class="mb-2.5 border-b border-dashed border-tape-muted/40 pb-1.5 text-center font-mono text-[10.5px] font-bold tracking-[0.08em] text-tape-muted uppercase">
                        {{ __('landing.register.closing_tape_head') }}
                    </p>
                    <img src="/landing/caixa-fita.webp" alt="{{ __('landing.fecha.tape_alt') }}" width="477" height="750" loading="lazy" decoding="async" class="block h-auto w-full rounded-[4px] border border-tape-muted/25">
                    <p class="mt-2.5 text-center font-mono text-[11px] text-tape-muted">{{ __('landing.fecha.example') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>
