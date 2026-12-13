@extends('layouts.guest')

@section('title', __('landing.meta.title'))
@section('description', __('landing.meta.description'))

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
    $shot = 'shot block h-auto w-full rounded-[6px] border border-border bg-card shadow-soft';
    $btnPrimary = 'inline-flex h-12 items-center justify-center gap-2 rounded-[6px] bg-primary px-6 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover';
    $btnGhost = 'inline-flex h-12 items-center justify-center gap-2 rounded-[6px] border border-input px-5 text-sm font-bold text-foreground hover:bg-muted';
@endphp

<a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-[8px] focus:bg-foreground focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-background">{{ __('landing.common.skip') }}</a>

{{-- Barra do topo (v5): marca à esquerda, ações à direita --}}
<header class="sticky top-0 z-40 border-b border-border bg-background">
    <div class="flex h-[62px] items-center gap-4 px-5 lg:px-10">
        <a href="{{ $locale === 'en' ? route('landing.en') : route('landing') }}" class="flex items-center gap-2.5 font-extrabold tracking-tight">
            <img src="/brand/mark-dark.svg" alt="" width="36" height="36" class="h-9 w-9 rounded-[8px] dark:hidden">
            <img src="/brand/mark-light.svg" alt="" width="36" height="36" class="hidden h-9 w-9 rounded-[8px] dark:block">
            <span class="text-[16px]">Bipra</span>
        </a>

        <nav aria-label="{{ __('landing.common.nav_label') }}" class="ml-auto flex items-center gap-0.5">
            <a href="#como" class="hidden rounded-[8px] px-3 py-2 text-sm font-bold text-muted-foreground hover:bg-muted hover:text-foreground sm:block">{{ __('landing.quick.como') }}</a>
            <a href="#planos" class="hidden rounded-[8px] px-3 py-2 text-sm font-bold text-muted-foreground hover:bg-muted hover:text-foreground sm:block">{{ __('landing.quick.planos') }}</a>
            <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                <button type="button" @click="open = !open" aria-haspopup="menu" :aria-expanded="open" aria-label="{{ $locale === 'en' ? 'EN, English' : 'PT, Português (Brasil)' }}" class="inline-flex h-11 items-center gap-1.5 rounded-[6px] px-2.5 text-[13px] font-semibold text-muted-foreground hover:bg-muted hover:text-foreground">
                    <img src="/flags/{{ $locale === 'en' ? 'us' : 'br' }}.svg" alt="" width="20" height="15" class="h-[15px] w-5 rounded-[3px] border border-border object-cover">{{ $locale === 'en' ? 'EN' : 'PT' }}<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </button>
                <div x-show="open" x-cloak role="menu" aria-label="{{ __('landing.common.lang_label') }}" class="absolute right-0 top-full z-50 mt-1 w-52 rounded-[6px] border border-border bg-card p-1 shadow-lg">
                    <a href="{{ route('landing') }}" hreflang="pt-BR" lang="pt-BR" role="menuitem" aria-current="{{ $locale !== 'en' ? 'true' : 'false' }}" class="flex min-h-9 items-center gap-2.5 rounded-[4px] px-2.5 text-[13px] {{ $locale !== 'en' ? 'bg-muted font-semibold text-foreground' : 'font-medium text-muted-foreground hover:bg-muted hover:text-foreground' }}">
                        <img src="/flags/br.svg" alt="" width="20" height="15" class="h-[15px] w-5 shrink-0 rounded-[3px] border border-border object-cover">Português (Brasil)<svg class="ml-auto {{ $locale !== 'en' ? '' : 'opacity-0' }}" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12l5 5L20 6"/></svg>
                    </a>
                    <a href="{{ route('landing.en') }}" hreflang="en" lang="en" role="menuitem" aria-current="{{ $locale === 'en' ? 'true' : 'false' }}" class="flex min-h-9 items-center gap-2.5 rounded-[4px] px-2.5 text-[13px] {{ $locale === 'en' ? 'bg-muted font-semibold text-foreground' : 'font-medium text-muted-foreground hover:bg-muted hover:text-foreground' }}">
                        <img src="/flags/us.svg" alt="" width="20" height="15" class="h-[15px] w-5 shrink-0 rounded-[3px] border border-border object-cover">English<svg class="ml-auto {{ $locale === 'en' ? '' : 'opacity-0' }}" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12l5 5L20 6"/></svg>
                    </a>
                </div>
            </div>
            <button type="button" onclick="window.posTheme.toggle()" aria-label="{{ __('landing.common.theme') }}" class="inline-flex h-10 w-10 items-center justify-center rounded-[8px] text-muted-foreground hover:bg-muted hover:text-foreground">
                <x-icon name="moon" class="h-5 w-5 icon-moon" /><x-icon name="sun" class="h-5 w-5 icon-sun" />
            </button>
            <a href="{{ route('login') }}" class="hidden h-11 items-center rounded-[8px] px-2.5 text-sm font-bold hover:bg-muted sm:inline-flex">{{ __('landing.common.login') }}</a>
            <a href="{{ route('register') }}" class="inline-flex h-11 items-center rounded-[6px] bg-primary px-3.5 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">{{ __('landing.common.register_short') }}</a>
        </nav>
    </div>
</header>

<main id="conteudo">
    @include('landing.partials.hero')
    @include('landing.partials.quick')
    @include('landing.partials.como')
    @include('landing.partials.cobra')
    @include('landing.partials.emite')
    @include('landing.partials.fecha')
    @include('landing.partials.estoque')
    @include('landing.partials.conecta')
    @include('landing.partials.limites')
    @include('landing.partials.planos')
    @include('landing.partials.cta')
</main>

@include('landing.partials.footer')
@endsection
