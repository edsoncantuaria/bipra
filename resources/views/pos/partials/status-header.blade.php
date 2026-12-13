{{-- Status do balcão: conexão, fila offline e abertura de caixa em modal --}}
<div class="flex flex-wrap items-center justify-between gap-2.5">
    <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1" x-data="{ registerOpen: false }">
        <h1 class="hidden truncate text-base font-bold text-primary-text sm:block">{{ $store->name }}</h1>
        @if(! $activeRegister)
            <button type="button" @click="registerOpen = true" data-testid="open-register" class="rounded-[8px] bg-warning/15 px-3 py-1 text-xs font-bold text-warning-text hover:underline">Caixa fechado · Abrir agora</button>
        @endif
        <span x-show="online" class="inline-block h-2 w-2 rounded-full bg-info" style="display:none" title="Online" role="img" aria-label="Online"></span>
        <span x-show="!online" class="rounded-[8px] bg-warning/15 px-2.5 py-1 text-xs font-bold text-warning-text" style="display:none">Offline — vendas ficam na fila local</span>
        <button type="button" x-show="offlineQueue.length > 0" @click="syncOfflineQueue()" class="rounded-[8px] bg-accent px-2.5 py-1 text-xs font-bold text-primary-text" style="display:none">
            Sincronizar (<span x-text="offlineQueue.length"></span>)
        </button>

        @if(! $activeRegister)
            {{-- Modal "Abrir caixa": a abertura é ação, não conteúdo do PDV --}}
            <div
                x-show="registerOpen"
                x-cloak
                x-transition.opacity
                style="display:none"
                class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 pb-24 sm:items-center sm:pb-4"
                @click.self="registerOpen = false"
                @keydown.escape.window="registerOpen && (registerOpen = false)"
            >
                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="open-register-title"
                    data-testid="open-register-modal"
                    class="w-full max-w-sm rounded-[6px] border border-border bg-card p-5 shadow-float"
                >
                    <header class="flex items-center justify-between gap-2">
                        <h2 id="open-register-title" class="text-[17px] font-semibold tracking-tight">Abrir caixa</h2>
                        <button type="button" @click="registerOpen = false" class="rounded-[6px] px-2.5 py-1 text-xs font-semibold text-muted-foreground hover:bg-muted hover:text-foreground">Fechar</button>
                    </header>
                    <p class="mt-1 text-sm text-muted-foreground">Informe o fundo de troco que está na gaveta para liberar vendas e recibos.</p>
                    <form method="POST" action="{{ route('cash.open') }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label for="quick_open_float" class="block text-xs font-bold">Fundo de troco (R$)</label>
                            <input id="quick_open_float" name="opening_float" value="100,00" required class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm font-extrabold tabular-nums">
                        </div>
                        <button type="submit" class="h-11 w-full rounded-[6px] bg-primary px-5 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">Abrir caixa agora</button>
                    </form>
                </section>
            </div>
        @endif
    </div>
</div>
