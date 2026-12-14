@extends('layouts.guest')

@section('title', __('landing.meta.title'))
@section('description', __('landing.meta.description'))
@section('body_class', 'counter-landing')
@section('theme_color', '#14110D')

@push('head')
    <link rel="canonical" href="{{ $locale === 'en' ? route('landing.en') : route('landing') }}">
    <link rel="alternate" hreflang="pt-BR" href="{{ route('landing') }}">
    <link rel="alternate" hreflang="en" href="{{ route('landing.en') }}">
    <link rel="alternate" hreflang="x-default" href="{{ route('landing') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ __('landing.meta.title') }}">
    <meta property="og:description" content="{{ __('landing.meta.description') }}">
    <meta property="og:image" content="{{ url('/brand/og.png') }}">
    <meta property="og:locale" content="{{ $locale === 'en' ? 'en_US' : 'pt_BR' }}">
@endpush

@section('content')
@php
    $shot = 'shot block h-auto w-full rounded-[6px] border border-counter-border bg-counter-surface';
    $btnPrimary = 'register-cta inline-flex h-12 items-center justify-center gap-2 rounded-[8px] px-6 text-sm font-extrabold';
    $btnGhost = 'register-key inline-flex h-12 items-center justify-center gap-2 rounded-[8px] px-5 text-sm font-bold text-counter-ink';
@endphp

<a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-[8px] focus:bg-counter-amber focus:px-4 focus:py-2 focus:text-sm focus:font-extrabold focus:text-counter-amber-ink">{{ __('landing.common.skip') }}</a>

{{-- Barra do balcão: chassi preto-de-balcão com marca e controles discretos --}}
<header class="sticky top-0 z-40 border-b border-counter-border bg-counter">
    <div class="mx-auto flex h-[58px] max-w-6xl items-center gap-3 px-4 lg:px-8">
        <a href="{{ $locale === 'en' ? route('landing.en') : route('landing') }}" class="flex items-center gap-2.5 font-extrabold tracking-tight text-counter-ink">
            <img src="/brand/mark-dark.svg" alt="" width="34" height="34" class="h-[34px] w-[34px] rounded-[8px] border border-counter-border">
            <span class="text-[16px]">Bipra</span>
            <span class="hidden rounded-[4px] border border-counter-border bg-counter-surface px-2 py-0.5 font-mono text-[11px] font-semibold tracking-[0.06em] text-counter-amber-hi md:inline-block">{{ __('landing.register.model') }}</span>
        </a>

        <nav aria-label="{{ __('landing.common.nav_label') }}" class="ml-auto flex items-center gap-1">
            <a href="#como" class="hidden rounded-[6px] px-3 py-2 text-sm font-semibold text-counter-muted hover:bg-counter-surface hover:text-counter-ink md:inline-flex">{{ __('landing.quick.como') }}</a>
            <a href="#planos" class="hidden rounded-[6px] px-3 py-2 text-sm font-semibold text-counter-muted hover:bg-counter-surface hover:text-counter-ink md:inline-flex">{{ __('landing.quick.planos') }}</a>
            <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                <button type="button" @click="open = !open" aria-haspopup="menu" :aria-expanded="open" aria-label="{{ $locale === 'en' ? 'EN, English' : 'PT, Português (Brasil)' }}" class="inline-flex h-10 items-center gap-1.5 rounded-[6px] px-2.5 text-[13px] font-semibold text-counter-muted hover:bg-counter-surface hover:text-counter-ink">
                    <img src="/flags/{{ $locale === 'en' ? 'us' : 'br' }}.svg" alt="" width="20" height="15" class="h-[15px] w-5 rounded-[3px] border border-counter-border object-cover">{{ $locale === 'en' ? 'EN' : 'PT' }}<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path data-morph-chev d="M6 9l6 6 6-6"/></svg>
                </button>
                <div x-show="open" x-cloak role="menu" aria-label="{{ __('landing.common.lang_label') }}" class="absolute right-0 top-full z-50 mt-1.5 w-52 rounded-[8px] border border-counter-border bg-counter-surface p-1 shadow-float">
                    <a href="{{ route('landing') }}" hreflang="pt-BR" lang="pt-BR" role="menuitem" aria-current="{{ $locale !== 'en' ? 'true' : 'false' }}" class="flex min-h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13px] {{ $locale !== 'en' ? 'bg-counter-key font-semibold text-counter-ink' : 'font-medium text-counter-muted hover:bg-counter-key hover:text-counter-ink' }}">
                        <img src="/flags/br.svg" alt="" width="20" height="15" class="h-[15px] w-5 shrink-0 rounded-[3px] border border-counter-border object-cover">Português (Brasil)<svg class="ml-auto {{ $locale !== 'en' ? 'text-counter-amber-hi' : 'opacity-0' }}" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12l5 5L20 6"/></svg>
                    </a>
                    <a href="{{ route('landing.en') }}" hreflang="en" lang="en" role="menuitem" aria-current="{{ $locale === 'en' ? 'true' : 'false' }}" class="flex min-h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13px] {{ $locale === 'en' ? 'bg-counter-key font-semibold text-counter-ink' : 'font-medium text-counter-muted hover:bg-counter-key hover:text-counter-ink' }}">
                        <img src="/flags/us.svg" alt="" width="20" height="15" class="h-[15px] w-5 shrink-0 rounded-[3px] border border-counter-border object-cover">English<svg class="ml-auto {{ $locale === 'en' ? 'text-counter-amber-hi' : 'opacity-0' }}" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12l5 5L20 6"/></svg>
                    </a>
                </div>
            </div>
            <button type="button" onclick="window.posTheme.toggle()" aria-label="{{ __('landing.common.theme') }}" class="inline-flex h-10 w-10 items-center justify-center rounded-[6px] text-counter-muted hover:bg-counter-surface hover:text-counter-ink">
                <x-icon name="moon" class="h-4 w-4 icon-moon" /><x-icon name="sun" class="h-4 w-4 icon-sun" />
            </button>
            <a href="{{ route('login') }}" class="hidden h-10 items-center rounded-[6px] px-3 text-sm font-semibold text-counter-muted hover:bg-counter-surface hover:text-counter-ink sm:inline-flex">{{ __('landing.common.login') }}</a>
            <a href="{{ route('register') }}" class="inline-flex h-10 items-center rounded-[6px] border border-counter-border bg-counter-key px-3.5 text-sm font-bold text-counter-ink hover:border-counter-amber hover:text-counter-amber-hi">{{ __('landing.common.register_short') }}</a>
        </nav>
    </div>
</header>

<main id="conteudo" class="bg-counter text-counter-ink">
    @include('landing.partials.hero')
    @include('landing.partials.quick')
    @include('landing.partials.cobra')
    @include('landing.partials.emite')
    @include('landing.partials.fecha')
    @include('landing.partials.como')
    @include('landing.partials.estoque')
    @include('landing.partials.conecta')
    @include('landing.partials.limites')
    @include('landing.partials.planos')
    @include('landing.partials.cta')
</main>

@include('landing.partials.footer')
@endsection
