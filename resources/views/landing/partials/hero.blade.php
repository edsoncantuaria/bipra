{{-- Frente da Caixa Registradora: visor monumental + teclas de produto + fita serrilhada ao vivo + teclas-âncora das praças --}}
@php
    $demoChips = __('landing.demo.chips');
    $demoLabels = collect($demoChips)->mapWithKeys(fn ($c) => [$c['id'] => $c['name']])->all();
@endphp
<section id="vende" data-tape-section class="scroll-mt-16 bg-counter px-4 pt-4 pb-8 sm:px-6 lg:px-8 lg:pt-8 lg:pb-14" aria-labelledby="h-vende">
    <div class="mx-auto max-w-6xl">
        <div class="register-chassis rounded-[14px] p-4 sm:p-6 lg:p-8">
            {{-- Faixa superior do chassi: título conciso + popover de detalhes + único CTA primário âmbar --}}
            <div class="flex flex-col gap-3.5 border-b border-counter-border pb-4 lg:flex-row lg:items-end lg:justify-between lg:gap-8 lg:pb-6">
                <div class="min-w-0">
                    <p class="font-mono text-[10.5px] font-semibold uppercase tracking-[0.12em] text-counter-amber-hi sm:text-[11px]">
                        {{ __('landing.hero.kicker') }}
                    </p>
                    <h1 id="h-vende" class="mt-1.5 text-[clamp(25px,3.2vw,42px)] leading-[1.04] font-extrabold tracking-[-0.032em] text-counter-ink sm:mt-2">
                        {{ __('landing.hero.title_1') }} <span class="block text-counter-ink sm:inline">{{ __('landing.hero.title_2') }}</span>
                    </h1>
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2 sm:mt-2.5">
                        <p class="hidden max-w-2xl text-[14px] leading-snug text-counter-muted sm:block">
                            {{ __('landing.hero.lead') }}
                        </p>
                        <div class="relative inline-block" x-data="{ tip: false }" @click.outside="tip = false" @keydown.escape="tip = false">
                            <button
                                type="button"
                                @click="tip = !tip"
                                :aria-expanded="tip"
                                aria-controls="hero-details-tip"
                                class="inline-flex h-7 items-center gap-1.5 rounded-[6px] border border-counter-border bg-counter-key px-2.5 font-mono text-[11px] font-semibold text-counter-amber-hi hover:border-counter-amber"
                            >
                                <x-icon name="info" class="h-3.5 w-3.5" />
                                <span>{{ __('landing.register.details_btn') }}</span>
                            </button>
                            <div
                                id="hero-details-tip"
                                x-show="tip"
                                x-cloak
                                role="region"
                                aria-label="{{ __('landing.register.details_btn') }}"
                                class="absolute left-0 top-full z-30 mt-2 w-[min(340px,calc(100vw-48px))] rounded-[8px] border border-counter-border bg-counter p-3.5 text-xs leading-relaxed text-counter-muted shadow-float"
                            >
                                <p class="text-counter-ink sm:hidden">{{ __('landing.hero.lead') }}</p>
                                <p class="mt-1.5 sm:mt-0">{{ __('landing.hero.note') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="shrink-0">
                    <a
                        href="{{ route('login') }}"
                        class="register-cta flex min-h-[50px] w-full items-center justify-between gap-4 rounded-[10px] px-5 text-[15.5px] font-extrabold sm:inline-flex sm:min-h-[60px] sm:min-w-[244px] sm:px-6 sm:text-[16px]"
                    >
                        <span>{{ __('landing.hero.cta_cash') }}</span>
                        <span class="rounded-[4px] bg-counter/15 px-2 py-0.5 font-mono text-[11px] font-bold tracking-[0.06em]" aria-hidden="true">ENTER</span>
                    </a>
                </div>
            </div>

            {{-- Corpo da registradora: visor monumental + fita serrilhada ao vivo + teclado tátil de produto --}}
            <div
                x-data='landingDemo(@json($demoLabels))'
                data-testid="demo-card"
                class="mt-4 grid gap-4 lg:mt-6 lg:grid-cols-[minmax(0,1.24fr)_minmax(0,0.96fr)] lg:gap-6"
            >
                {{-- Coluna esquerda: visor embutido + fenda da impressora térmica com fita creme serrilhada --}}
                <div class="flex flex-col">
                    <div class="register-visor rounded-[10px] px-4 py-3.5 sm:px-6 sm:py-5">
                        <div class="flex items-center justify-between gap-3 font-mono text-[10.5px] font-semibold uppercase tracking-[0.1em] sm:text-[11px]">
                            <span class="inline-flex items-center gap-2 text-counter-amber-hi">
                                <span class="h-2 w-2 rounded-full bg-counter-amber-hi" aria-hidden="true"></span>
                                {{ __('landing.register.status') }}
                            </span>
                            <span
                                class="text-counter-muted tabular-nums"
                                x-text="itemCount === 0 ? @js(__('landing.register.items_zero')) : (itemCount === 1 ? @js(__('landing.register.items_one')) : itemCount + ' ' + @js(__('landing.register.items_many')))"
                            >{{ __('landing.register.items_zero') }}</span>
                        </div>

                        <div class="mt-2.5 flex items-end justify-between gap-4 sm:mt-4">
                            <div class="min-w-0 flex-1">
                                <span class="block font-mono text-[10.5px] font-semibold uppercase tracking-[0.12em] text-counter-muted sm:text-[11px]">
                                    {{ __('landing.register.visor_label') }}
                                </span>
                                <div class="total-wrap mt-1 w-full">
                                    <div
                                        class="value visor-total text-[clamp(38px,5.6vw,74px)]"
                                        data-testid="demo-total"
                                        x-effect="window.setLiveTotal($el, totalCents)"
                                    ><small>R$</small>0,00</div>
                                    <i class="fillet mt-1.5" aria-hidden="true"></i>
                                </div>
                            </div>

                            <dl class="hidden shrink-0 space-y-1.5 border-l border-counter-border/80 pl-5 text-right font-mono text-[10.5px] uppercase sm:block">
                                <div>
                                    <dt class="text-counter-muted">{{ __('landing.register.visor_methods_label') }}</dt>
                                    <dd class="font-bold text-counter-ink">{{ __('landing.register.visor_methods_value') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-counter-muted">{{ __('landing.register.visor_receipt_label') }}</dt>
                                    <dd class="font-bold text-counter-amber-hi">{{ __('landing.register.visor_receipt_value') }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    {{-- Fenda de saída + fita creme serrilhada (80 mm proporcional saindo do visor) --}}
                    <div class="mx-auto mt-3 w-full max-w-[390px] px-1">
                        <div class="tape-slot" aria-hidden="true"></div>
                        <div class="thermal-tape mx-2.5 -mt-1.5 rounded-b-[2px] px-4 pt-3 pb-3.5 font-mono text-[11.5px] leading-relaxed sm:pt-3.5 sm:pb-4 sm:text-[12px]">
                            <div class="flex items-center justify-between border-b border-dashed border-tape-muted/40 pb-1 text-[10px] font-semibold tracking-[0.06em] text-tape-muted uppercase sm:pb-1.5 sm:text-[10.5px]">
                                <span>{{ __('landing.register.tape_head') }}</span>
                                <span>BIPRA #01</span>
                            </div>

                            <div class="mt-1.5 min-h-[26px] sm:mt-2 sm:min-h-[34px]">
                                <p x-show="lines.length === 0" class="text-[11px] text-tape-muted sm:text-[11.5px]">
                                    {{ __('landing.register.tape_idle') }}
                                </p>
                                <ul x-show="lines.length > 0" x-cloak class="space-y-1">
                                    <template x-for="line in lines" :key="line.id">
                                        <li class="flex items-baseline justify-between gap-2 text-tape-ink">
                                            <span class="truncate"><strong x-text="line.qty + '×'"></strong> <span x-text="line.name"></span></span>
                                            <span class="shrink-0 font-bold tabular-nums" x-text="'R$ ' + line.subtotal"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Coluna direita: teclado físico de produtos reais do seeder --}}
                <div class="flex flex-col justify-between rounded-[10px] border border-counter-border bg-counter px-3.5 py-3.5 sm:p-5">
                    <div>
                        <span class="block font-mono text-[10.5px] font-semibold uppercase tracking-[0.1em] text-counter-muted sm:text-[11px]">
                            {{ __('landing.demo.title') }}
                        </span>

                        <div class="mt-2.5 flex flex-col gap-2 sm:mt-3 sm:gap-2.5">
                            @foreach($demoChips as $idx => $chip)
                                <button
                                    type="button"
                                    @click="add({{ $chip['id'] }})"
                                    data-testid="demo-chip-{{ $chip['id'] }}"
                                    :class="qty({{ $chip['id'] }}) > 0 ? 'register-key-active' : ''"
                                    class="register-key flex min-h-[48px] w-full items-center gap-3 rounded-[9px] px-3.5 py-2 text-left sm:min-h-[62px] sm:px-4 sm:py-2.5"
                                >
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-[5px] border border-counter-border bg-counter font-mono text-[10.5px] font-bold text-counter-amber-hi sm:h-7 sm:w-7 sm:text-[11px]">
                                        {{ sprintf('%02d', $idx + 1) }}
                                    </span>
                                    <span class="min-w-0 flex-1 truncate text-[14.5px] font-bold text-counter-ink sm:text-[15px]">
                                        {{ $chip['name'] }}
                                    </span>
                                    <span
                                        class="flex h-6 min-w-6 items-center justify-center rounded-[5px] bg-counter-amber px-1.5 font-mono text-[11px] font-extrabold text-counter-amber-ink"
                                        :class="qty({{ $chip['id'] }}) > 0 ? 'inline-flex badge-in' : 'hidden'"
                                        aria-hidden="true"
                                        x-text="qty({{ $chip['id'] }}) + '×'"
                                    ></span>
                                    <span class="shrink-0 font-mono text-[14px] font-bold text-counter-amber-hi tabular-nums sm:text-[14.5px]">
                                        {{ $chip['price'] }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-3.5 flex items-center justify-between gap-3 border-t border-counter-border pt-3 sm:mt-4">
                        <p class="text-[11.5px] leading-snug text-counter-muted sm:text-[12px]">
                            {{ __('landing.demo.foot') }}
                        </p>
                        <button
                            type="button"
                            @click="reset()"
                            data-testid="demo-reset"
                            class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-[6px] border border-counter-border bg-counter-surface px-3 font-mono text-[11.5px] font-bold text-counter-ink hover:border-counter-amber hover:text-counter-amber-hi sm:h-9 sm:text-[12px]"
                        >
                            <span>C</span>
                            <span>{{ __('landing.demo.reset') }}</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Teclas grandes de navegação-âncora: Vender / Caixa / A receber / Estoque --}}
            <nav aria-label="{{ __('landing.register.keys_nav_label') }}" class="mt-5 border-t border-counter-border pt-4 lg:mt-7 lg:pt-5">
                <div class="grid grid-cols-2 gap-2.5 lg:grid-cols-4 lg:gap-3">
                    @foreach(__('landing.register.keys') as $key)
                        <a
                            href="{{ $key['href'] }}"
                            class="register-key group flex min-h-[68px] flex-col justify-between rounded-[10px] px-3.5 py-3 sm:min-h-[78px] sm:px-4"
                        >
                            <span class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] font-bold tracking-[0.08em] text-counter-amber-hi">{{ $key['fn'] }}</span>
                                <x-icon name="arrow-right" class="h-3.5 w-3.5 text-counter-muted transition-transform group-hover:translate-x-0.5 group-hover:text-counter-amber-hi" />
                            </span>
                            <span class="mt-2 block">
                                <strong class="block text-[15px] font-extrabold tracking-tight text-counter-ink">{{ $key['label'] }}</strong>
                                <span class="mt-0.5 block text-[12px] leading-tight text-counter-muted">{{ $key['sub'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </nav>
        </div>
    </div>
</section>
