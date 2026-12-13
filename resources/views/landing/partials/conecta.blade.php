{{-- Conecta: API v1 e Webhooks --}}
<section id="conecta" data-tape-section class="scroll-mt-16 border-t border-counter-border bg-counter-surface px-4 py-16 sm:px-6 lg:px-8 lg:py-20" aria-labelledby="h-conecta">
    <div class="mx-auto grid max-w-6xl gap-10 xl:grid-cols-2">
        <div>
            <p class="font-mono text-xs font-semibold tracking-[0.1em] text-counter-amber-hi uppercase">API · {{ __('landing.nav.conecta') }}</p>
            <h2 id="h-conecta" class="mt-2 text-2xl leading-tight font-extrabold tracking-tight text-counter-ink sm:text-3xl">{{ __('landing.conecta.title') }}</h2>
            <p class="mt-3 text-sm leading-relaxed text-counter-muted">{{ __('landing.conecta.text') }}</p>
            <dl class="mt-6 divide-y divide-counter-border border-y border-counter-border text-sm">
                @foreach(__('landing.conecta.rows') as $r)
                    <div class="grid gap-1 py-3 sm:grid-cols-[120px_1fr] sm:gap-4">
                        <dt class="font-mono text-xs font-bold text-counter-ink uppercase">{{ $r['k'] }}</dt>
                        <dd class="text-xs leading-relaxed text-counter-muted sm:text-[13.5px]">{{ $r['v'] }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('api.docs') }}" class="register-key inline-flex h-11 items-center rounded-[8px] px-5 text-sm font-bold text-counter-ink">{{ __('landing.conecta.docs') }}</a>
                <a href="{{ route('api.v1.openapi') }}" class="inline-flex h-11 items-center rounded-[8px] border border-counter-border bg-counter px-4 font-mono text-xs font-bold text-counter-amber-hi hover:border-counter-amber">openapi.json</a>
            </div>
        </div>

        <div class="min-w-0 self-start overflow-hidden rounded-[10px] border border-counter-border bg-counter text-counter-ink">
            <div class="flex items-center justify-between gap-3 border-b border-counter-border bg-counter-key px-4 py-2.5 font-mono text-xs">
                <span class="font-bold text-counter-amber-hi">POST /api/v1/sales</span>
                <span class="text-counter-muted">application/json</span>
            </div>
            <pre class="overflow-x-auto p-5 font-mono text-[12px] leading-6 text-counter-ink" tabindex="0"><span class="text-counter-muted">Authorization: Bearer pos_live_…
Idempotency-Key: 9b4e2f10-3a2c-4f11</span>

{
  "items": [{ "product_id": 1, "qty": 2 }],
  "payments": [
    { "method": "pix",  "amount_cents": 1000 },
    { "method": "cash", "amount_cents": 300 }
  ]
}</pre>
            <div class="border-t border-counter-border bg-counter-key px-4 py-2.5 font-mono text-xs text-counter-muted">{{ __('landing.conecta.webhook_label') }}: sha256=…</div>
            <pre class="overflow-x-auto px-5 py-4 font-mono text-[12px] leading-6 text-counter-ink" tabindex="0">{
  "id": "…",
  "event": "sale.created",
  "occurred_at": "…",
  "data": { "code": "000123", "total_cents": 1300, … }
}</pre>
        </div>
    </div>
</section>
