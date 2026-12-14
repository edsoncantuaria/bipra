<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Painel de balcão do Bipra para venda rápida, caixa do dia, estoque e recibos.">
    <meta name="theme-color" content="#14110D">
    <title>@yield('title', 'Bipra')</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/brand/apple-touch-icon.png">
    <link rel="manifest" href="/manifest.webmanifest">
    <script>
        if (localStorage.getItem('pos_theme') === 'dark' || (!localStorage.getItem('pos_theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="min-h-screen bg-background text-foreground antialiased"
    x-data="{
        pinModal: false,
        toast: null,
        toastId: 0,
        toastTimer: null,
        toastMsg: @js(session('toast')),
        pushToast(detail) {
            if (!detail) return;
            if (this.toastTimer) clearTimeout(this.toastTimer);
            const id = ++this.toastId;
            const normalized = typeof detail === 'string'
                ? { id, msg: detail, actionLabel: null, actionHref: null, actionEvent: null, actionPayload: null, duration: 3500 }
                : {
                    id,
                    msg: detail.msg || '',
                    actionLabel: detail.actionLabel || null,
                    actionHref: detail.actionHref || null,
                    actionEvent: detail.actionEvent || null,
                    actionPayload: detail.actionPayload ?? null,
                    duration: detail.duration || (detail.actionLabel ? 6000 : 3500),
                };
            if (!normalized.msg) return;
            this.toast = normalized;
            this.toastTimer = setTimeout(() => {
                if (this.toast?.id === id) this.toast = null;
            }, normalized.duration);
        },
        runToastAction() {
            if (!this.toast) return;
            const ev = this.toast.actionEvent;
            const payload = this.toast.actionPayload;
            this.dismissToast();
            if (ev) window.dispatchEvent(new CustomEvent(ev, { detail: payload }));
        },
        dismissToast() {
            if (this.toastTimer) clearTimeout(this.toastTimer);
            this.toastTimer = null;
            this.toast = null;
        },
        init() {
            if (this.toastMsg) this.pushToast(this.toastMsg);
            window.addEventListener('pos-toast', (e) => this.pushToast(e.detail));
        },
    }"
>

{{-- Toast único acionável no canto --}}
<div class="toast-stack" aria-live="polite">
    <div x-show="toast" x-cloak class="toast" role="status" data-testid="app-toast">
        <span class="min-w-0 flex-1" x-text="toast?.msg"></span>
        <template x-if="toast?.actionLabel && toast?.actionHref">
            <a :href="toast.actionHref" class="toast-action" x-text="toast.actionLabel"></a>
        </template>
        <template x-if="toast?.actionLabel && toast?.actionEvent">
            <button type="button" @click="runToastAction()" class="toast-action" x-text="toast.actionLabel"></button>
        </template>
        <button type="button" @click="dismissToast()" aria-label="Fechar aviso" class="toast-close">×</button>
    </div>
</div>

@php
    $userName = auth()->user()->name;
    $initials = collect(explode(' ', trim($userName)))->filter()->map(fn($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
    $cashOpen = isset($activeRegister) ? $activeRegister !== null : (isset($active) ? $active !== null : null);
    $cashCode = isset($activeRegister) && $activeRegister ? $activeRegister->code : (isset($active) && $active ? $active->code : null);
@endphp

{{-- Barra do app: selo preto-de-balcão + âmbar-tecla, mantendo o espaço de trabalho limpo --}}
<header class="appbar-shell sticky top-0 z-40 border-b border-rail-border bg-rail text-rail-foreground">
    <div class="flex h-[62px] items-center gap-6 px-4 lg:px-8">
        <a href="{{ route('pos.index') }}" class="flex items-center gap-2.5 font-extrabold tracking-tight text-rail-foreground">
            <img src="/brand/mark-dark.svg" alt="" class="h-9 w-9 rounded-[8px] border border-rail-border">
            <span class="text-[16px]">Bipra</span>
            <span class="hidden rounded-[4px] border border-rail-border bg-counter-key px-2 py-0.5 font-mono text-[10.5px] font-bold tracking-[0.08em] text-counter-amber-hi uppercase xl:inline-flex">Balcão</span>
        </a>

        <nav aria-label="Principal" class="hidden h-full items-stretch gap-0.5 sm:flex">
            <a href="{{ route('pos.index') }}" class="relative flex items-center px-4 text-sm font-bold transition-colors {{ request()->routeIs('pos.*') ? 'text-counter-amber-hi' : 'text-rail-muted hover:text-rail-foreground' }}">
                Vender
                @if(request()->routeIs('pos.*'))<span class="absolute inset-x-3 bottom-0 h-[3px] rounded-t-[2px] bg-counter-amber"></span>@endif
            </a>
            <a href="{{ route('cash.index') }}" class="relative flex items-center px-4 text-sm font-bold transition-colors {{ request()->routeIs('cash.*') ? 'text-counter-amber-hi' : 'text-rail-muted hover:text-rail-foreground' }}">
                Caixa
                @if(request()->routeIs('cash.*'))<span class="absolute inset-x-3 bottom-0 h-[3px] rounded-t-[2px] bg-counter-amber"></span>@endif
            </a>
            <a href="{{ route('receivables.index') }}" class="relative flex items-center px-4 text-sm font-bold transition-colors {{ request()->routeIs('receivables.*') ? 'text-counter-amber-hi' : 'text-rail-muted hover:text-rail-foreground' }}">
                A receber
                @if(request()->routeIs('receivables.*'))<span class="absolute inset-x-3 bottom-0 h-[3px] rounded-t-[2px] bg-counter-amber"></span>@endif
            </a>
            <a href="{{ route('products.index') }}" class="relative flex items-center px-4 text-sm font-bold transition-colors {{ request()->routeIs('products.*') ? 'text-counter-amber-hi' : 'text-rail-muted hover:text-rail-foreground' }}">
                Estoque
                @if(request()->routeIs('products.*'))<span class="absolute inset-x-3 bottom-0 h-[3px] rounded-t-[2px] bg-counter-amber"></span>@endif
            </a>
            <a href="{{ route('sales.index') }}" class="relative flex items-center px-4 text-sm font-bold transition-colors {{ request()->routeIs('sales.*', 'receipts.*') ? 'text-counter-amber-hi' : 'text-rail-muted hover:text-rail-foreground' }}">
                Recibos
                @if(request()->routeIs('sales.*', 'receipts.*'))<span class="absolute inset-x-3 bottom-0 h-[3px] rounded-t-[2px] bg-counter-amber"></span>@endif
            </a>
        </nav>

        <div class="ml-auto flex items-center gap-2.5">
            @if($cashOpen === true)
                <span class="hidden items-center gap-1.5 rounded-[6px] border border-rail-border bg-counter-key px-3 py-1 font-mono text-xs font-semibold text-counter-amber-hi sm:inline-flex">
                    <span class="h-1.5 w-1.5 rounded-full bg-counter-amber-hi"></span>
                    Caixa #{{ $cashCode }} aberto
                </span>
            @elseif($cashOpen === false)
                <a href="{{ route('cash.index') }}" class="hidden rounded-[6px] bg-counter-amber px-3 py-1 text-xs font-extrabold text-counter-amber-ink hover:bg-counter-amber-hi sm:inline-flex">Caixa fechado · abrir</a>
            @endif
            <span class="hidden text-[13px] font-semibold text-rail-muted lg:inline">{{ $userName }}</span>
            <a href="{{ route('suppliers.index') }}" @can('manage-catalog') class="hidden h-9 items-center rounded-[6px] px-2 text-xs font-semibold {{ request()->routeIs('suppliers.*') ? 'text-counter-amber-hi' : 'text-rail-muted hover:bg-counter-key hover:text-rail-foreground' }} md:inline-flex" @endcan>Preços</a>
            <a href="{{ route('reports.index') }}" @can('view-reports') class="hidden h-9 items-center rounded-[6px] px-2 text-xs font-semibold text-rail-muted hover:bg-counter-key hover:text-rail-foreground md:inline-flex" @endcan>Relat.</a>
            <a href="{{ route('settings.index') }}" class="hidden h-9 items-center rounded-[6px] px-2 text-xs font-semibold text-rail-muted hover:bg-counter-key hover:text-rail-foreground md:inline-flex">Config.</a>
            <button type="button" onclick="window.posTheme.toggle()" aria-label="Alternar tema claro e escuro" class="flex h-9 w-9 items-center justify-center rounded-[6px] border border-rail-border bg-counter-key text-rail-muted hover:border-counter-amber hover:text-rail-foreground">
                <svg class="h-4 w-4 icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                <svg class="h-4 w-4 icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
            </button>
            <button type="button" @click="pinModal = true" class="flex h-9 w-9 items-center justify-center rounded-[6px] bg-counter-amber text-xs font-extrabold text-counter-amber-ink hover:bg-counter-amber-hi">
                {{ $initials ?: 'OP' }}<span class="sr-only"> — Trocar operador por PIN</span>
            </button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" aria-label="Sair da conta" class="flex h-9 w-9 items-center justify-center rounded-[6px] text-rail-muted hover:bg-counter-key hover:text-rail-foreground">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                </button>
            </form>
        </div>
    </div>
</header>

<main class="px-4 pb-[calc(var(--nav-h)+40px)] pt-5 sm:pb-10 lg:px-8 lg:pt-6 lg:pb-8">
    @if($errors->any())
        <div class="mb-4 rounded-[6px] border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm font-medium text-destructive" role="alert">
            <ul class="list-disc space-y-1 pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

{{-- Navegação inferior no celular: trilho preto-de-balcão com tecla ativa em âmbar --}}
<nav aria-label="Navegação principal" class="bottomnav-shell fixed inset-x-0 bottom-0 z-50 flex h-[76px] items-stretch border-t border-rail-border bg-rail px-2 pb-[env(safe-area-inset-bottom)] sm:hidden">
    <a href="{{ route('pos.index') }}" class="relative flex flex-1 flex-col items-center justify-center gap-0.5 rounded-[6px] text-[10.5px] font-semibold {{ request()->routeIs('pos.*') ? 'text-counter-amber-hi' : 'text-rail-muted' }}">
        @if(request()->routeIs('pos.*'))<span class="absolute inset-x-3 top-0 h-[2px] rounded-b-[2px] bg-counter-amber"></span>@endif
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
        Vender
    </a>
    <a href="{{ route('cash.index') }}" class="relative flex flex-1 flex-col items-center justify-center gap-0.5 rounded-[6px] text-[10.5px] font-semibold {{ request()->routeIs('cash.*') ? 'text-counter-amber-hi' : 'text-rail-muted' }}">
        @if(request()->routeIs('cash.*'))<span class="absolute inset-x-3 top-0 h-[2px] rounded-b-[2px] bg-counter-amber"></span>@endif
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="12" x="2" y="6" rx="2"/><path d="M2 10h20M6 15h4"/></svg>
        Caixa
    </a>
    <a href="{{ route('receivables.index') }}" class="relative flex flex-1 flex-col items-center justify-center gap-0.5 rounded-[6px] text-[10.5px] font-semibold {{ request()->routeIs('receivables.*') ? 'text-counter-amber-hi' : 'text-rail-muted' }}">
        @if(request()->routeIs('receivables.*'))<span class="absolute inset-x-3 top-0 h-[2px] rounded-b-[2px] bg-counter-amber"></span>@endif
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="M9 15l2 2 4-4"/></svg>
        A receber
    </a>
    <a href="{{ route('products.index') }}" class="relative flex flex-1 flex-col items-center justify-center gap-0.5 rounded-[6px] text-[10.5px] font-semibold {{ request()->routeIs('products.*') ? 'text-counter-amber-hi' : 'text-rail-muted' }}">
        @if(request()->routeIs('products.*'))<span class="absolute inset-x-3 top-0 h-[2px] rounded-b-[2px] bg-counter-amber"></span>@endif
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/></svg>
        Estoque
    </a>
    <a href="{{ route('sales.index') }}" class="relative flex flex-1 flex-col items-center justify-center gap-0.5 rounded-[6px] text-[10.5px] font-semibold {{ request()->routeIs('sales.*', 'receipts.*') ? 'text-counter-amber-hi' : 'text-rail-muted' }}">
        @if(request()->routeIs('sales.*', 'receipts.*'))<span class="absolute inset-x-3 top-0 h-[2px] rounded-b-[2px] bg-counter-amber"></span>@endif
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2h12a1 1 0 0 1 1 1v18l-3.5-2-3.5 2-3.5-2L5 21V3a1 1 0 0 1 1-1z"/><path d="M9 8h6M9 12h6"/></svg>
        Recibos
    </a>
</nav>

{{-- Modal troca rápida de operador por PIN --}}
<div x-show="pinModal" x-transition class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 sm:items-center" style="display:none" @click.self="pinModal = false">
    <div class="w-full max-w-sm rounded-[6px] border border-border bg-card p-6 shadow-float">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold tracking-tight">Trocar operador por PIN</h2>
            <button type="button" @click="pinModal = false" class="rounded-[6px] px-2.5 py-1 text-sm font-bold text-muted-foreground hover:bg-muted">Fechar</button>
        </div>
        <p class="mt-1 text-xs text-muted-foreground">Operador atual: <strong>{{ $userName }}</strong> ({{ auth()->user()->roleLabel() }}). Digite outro PIN para assumir o balcão.</p>
        <form method="POST" action="{{ route('operator.pin') }}" class="mt-4 space-y-4">
            @csrf
            <div>
                <label for="operator_pin" class="block text-xs font-bold text-foreground">PIN do operador</label>
                <input id="operator_pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" required autofocus class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-center font-mono text-lg font-bold tracking-widest">
            </div>
            <button type="submit" class="h-12 w-full rounded-[6px] bg-primary text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">
                Assumir balcão
            </button>
        </form>
    </div>
</div>
@include('partials.confirm-dialog')
</body>
</html>
