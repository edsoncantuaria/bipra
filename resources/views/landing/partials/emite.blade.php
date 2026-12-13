{{-- Praça F3 · Emite e A receber: fita creme serrilhada saindo da fenda da registradora --}}
<section id="emite" data-tape-section class="scroll-mt-16 border-y border-counter-border bg-counter-surface px-4 py-16 sm:px-6 lg:px-8 lg:py-20" aria-labelledby="h-emite">
    <div class="mx-auto grid max-w-6xl items-start gap-10 md:grid-cols-[minmax(0,340px)_minmax(0,1fr)] lg:gap-16">
        {{-- Objeto fita térmica serrilhada emergindo da fenda escura --}}
        <div class="mx-auto w-full max-w-[340px]">
            <div class="tape-slot" aria-hidden="true"></div>
            <div class="thermal-tape mx-3 -mt-1.5 rounded-b-[2px] px-4 pt-5 pb-6">
                <p class="mb-3 border-b border-dashed border-tape-muted/40 pb-2 text-center font-mono text-[11px] font-bold tracking-[0.08em] text-tape-muted uppercase">
                    {{ __('landing.register.tape_head') }}
                </p>
                <img src="/landing/recibo-termico.webp" alt="{{ __('landing.emite.img_alt') }}" width="640" height="646" loading="lazy" decoding="async" class="block h-auto w-full rounded-[4px] border border-tape-muted/25">
            </div>
        </div>

        <div class="pt-2">
            <p class="font-mono text-xs font-semibold tracking-[0.1em] text-counter-amber-hi uppercase">F3 · {{ __('landing.nav.emite') }}</p>
            <h2 id="h-emite" class="mt-2 max-w-xl text-2xl leading-tight font-extrabold tracking-tight text-counter-ink sm:text-3xl">{{ __('landing.emite.title') }}</h2>
            <p class="mt-3 max-w-xl text-sm leading-relaxed text-counter-muted">{{ __('landing.emite.text') }}</p>

            <ul class="mt-6 divide-y divide-counter-border border-y border-counter-border">
                @foreach(__('landing.emite.list') as $item)
                    <li class="flex items-center gap-3 py-3 text-[14.5px] font-semibold text-counter-ink">
                        <x-icon name="check" class="h-4 w-4 shrink-0 text-counter-amber-hi" />
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6" x-data="{ tip: false }" @click.outside="tip = false" @keydown.escape="tip = false">
                <button
                    type="button"
                    @click="tip = !tip"
                    :aria-expanded="tip"
                    class="inline-flex items-center gap-2 rounded-[6px] border border-counter-border bg-counter-key px-3 py-2 font-mono text-xs font-semibold text-counter-amber-hi hover:border-counter-amber"
                >
                    <x-icon name="info" class="h-4 w-4" />
                    <span>{{ __('landing.emite.notice_title') }} · {{ __('landing.register.receipt_tip_btn') }}</span>
                </button>
                <p x-show="tip" x-cloak class="mt-2.5 max-w-xl rounded-[8px] border border-dashed border-counter-border bg-counter p-3.5 text-xs leading-relaxed text-counter-muted">
                    <strong class="text-counter-ink">{{ __('landing.emite.notice_title') }}.</strong> {{ __('landing.emite.notice_text') }}
                </p>
            </div>
        </div>
    </div>
</section>
