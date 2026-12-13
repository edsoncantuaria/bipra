{{-- Índice do balcão: quatro linhas diretas para cada tela real --}}
<section id="como" class="scroll-mt-16 border-y border-counter-border bg-counter-surface px-4 py-14 sm:px-6 lg:px-8" aria-labelledby="h-como">
    <div class="mx-auto max-w-4xl">
        <h2 id="h-como" class="text-xl font-extrabold tracking-tight text-counter-ink sm:text-2xl">{{ __('landing.como.title') }}</h2>
        <ul class="mt-4 list-none divide-y divide-counter-border border-y border-counter-border p-0">
            @foreach(__('landing.como.lines') as $line)
                <li class="flex flex-wrap items-baseline gap-x-4 gap-y-1 py-3.5 text-[14px]">
                    <strong class="min-w-[84px] font-mono text-xs font-bold tracking-[0.06em] text-counter-amber-hi uppercase">{{ $line['key'] }}</strong>
                    <span class="min-w-[200px] flex-1 text-counter-muted">{{ $line['text'] }}</span>
                    @if($line['key'] === 'Cobra' || $line['key'] === 'Charge')
                        <a href="{{ route('pos.index') }}" class="whitespace-nowrap font-mono text-xs font-bold text-counter-amber-hi no-underline hover:underline hover:underline-offset-[3px]">{{ $line['label'] }} →</a>
                    @elseif($line['key'] === 'Emite' || $line['key'] === 'Receipt')
                        <a href="{{ route('sales.index') }}" class="whitespace-nowrap font-mono text-xs font-bold text-counter-amber-hi no-underline hover:underline hover:underline-offset-[3px]">{{ $line['label'] }} →</a>
                    @elseif($line['key'] === 'Fecha' || $line['key'] === 'Close')
                        <a href="{{ route('cash.index') }}" class="whitespace-nowrap font-mono text-xs font-bold text-counter-amber-hi no-underline hover:underline hover:underline-offset-[3px]">{{ $line['label'] }} →</a>
                    @else
                        <a href="{{ route('products.index') }}" class="whitespace-nowrap font-mono text-xs font-bold text-counter-amber-hi no-underline hover:underline hover:underline-offset-[3px]">{{ $line['label'] }} →</a>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
