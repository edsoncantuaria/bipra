{{-- Praça F1 · Vender e Cobrar: tela real do PDV + pagamento misto e QR Pix --}}
<section id="cobra" data-tape-section class="scroll-mt-16 bg-counter px-4 py-16 sm:px-6 lg:px-8 lg:py-20" aria-labelledby="h-cobra">
    <div class="mx-auto max-w-6xl">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="font-mono text-xs font-semibold tracking-[0.1em] text-counter-amber-hi uppercase">F1 · {{ __('landing.nav.cobra') }}</p>
                <h2 id="h-cobra" class="mt-2 max-w-2xl text-2xl leading-tight font-extrabold tracking-tight text-counter-ink sm:text-3xl">{{ __('landing.cobra.title') }}</h2>
            </div>
            <p class="max-w-lg text-sm leading-relaxed text-counter-muted">{{ __('landing.cobra.text') }}</p>
        </div>

        {{-- Tela real do balcão em moldura técnica escura (não mockup de aparelho) --}}
        <figure data-reveal="tape-print" class="is-visible counter-screen-frame mt-8 overflow-hidden rounded-[12px]">
            <div class="flex items-center justify-between border-b border-counter-border bg-counter px-4 py-2.5 font-mono text-[11px] font-semibold tracking-[0.08em] text-counter-muted">
                <span class="inline-flex items-center gap-2 text-counter-amber-hi">
                    <span class="h-1.5 w-1.5 rounded-full bg-counter-amber-hi" aria-hidden="true"></span>
                    {{ __('landing.register.screen_bar') }}
                </span>
                <span>{{ __('landing.hero.caption') }}</span>
            </div>
            <div class="p-3 sm:p-4">
                <img src="/landing/pdv-desktop.webp" alt="{{ __('landing.hero.img_alt') }}" width="1600" height="1000" loading="lazy" decoding="async" class="{{ $shot }}">
            </div>
            <figcaption class="border-t border-counter-border bg-counter px-4 py-2 font-mono text-[11.5px] text-counter-muted">{{ __('landing.hero.caption') }} {{ __('landing.common.real_screen') }}</figcaption>
        </figure>

        {{-- Bancada assimétrica: cobrança mista + módulo Pix com popover ⓘ --}}
        <div class="mt-8 grid items-start gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,0.65fr)]">
            <div class="counter-screen-frame overflow-hidden rounded-[12px] p-3 sm:p-4">
                <img src="/landing/cobranca.webp" alt="{{ __('landing.cobra.img_alt') }}" width="1120" height="768" loading="lazy" decoding="async" class="{{ $shot }}">
            </div>

            <div class="counter-screen-frame rounded-[12px] p-5">
                <img src="/landing/pix-qr.webp" alt="{{ __('landing.cobra.pix_alt') }}" width="480" height="675" loading="lazy" decoding="async" class="{{ $shot }} mx-auto max-w-[230px]">
                <h3 class="mt-4 text-base font-extrabold text-counter-ink">{{ __('landing.cobra.pix_title') }}</h3>
                <div class="relative mt-2" x-data="{ tip: false }" @click.outside="tip = false" @keydown.escape="tip = false">
                    <button
                        type="button"
                        @click="tip = !tip"
                        :aria-expanded="tip"
                        class="inline-flex items-center gap-1.5 rounded-[6px] border border-counter-border bg-counter-key px-2.5 py-1.5 font-mono text-[11.5px] font-semibold text-counter-amber-hi hover:border-counter-amber"
                    >
                        <x-icon name="info" class="h-3.5 w-3.5" />
                        <span>{{ __('landing.register.pix_tip_btn') }}</span>
                    </button>
                    <p x-show="tip" x-cloak class="mt-2 rounded-[6px] border border-counter-border bg-counter p-3 text-xs leading-relaxed text-counter-muted">
                        {{ __('landing.cobra.pix_text') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
