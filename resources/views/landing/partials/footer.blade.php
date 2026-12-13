<footer class="border-t border-counter-border bg-counter px-4 py-8 text-xs text-counter-muted sm:px-6 lg:px-8">
    <div class="mx-auto flex max-w-6xl flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <p><strong class="text-counter-ink">Bipra</strong> · {{ __('landing.footer.license') }} {{ __('landing.footer.text') }}</p>
        <p class="flex items-center gap-4">
            <a href="{{ route('api.docs') }}" class="font-mono font-semibold text-counter-amber-hi underline underline-offset-2 hover:text-counter-ink">API v1</a>
            <span>{{ __('landing.footer.by') }} <a href="https://edsondev.com.br" target="_blank" rel="noopener" class="font-semibold text-counter-ink underline underline-offset-2 hover:text-counter-amber-hi">edsondev.com.br</a></span>
        </p>
    </div>
</footer>
