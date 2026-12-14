@extends('layouts.app')

@section('title', 'Comparador de fornecedores · Bipra')

@section('content')
@php use App\Domain\Support\Money; @endphp
<div
    class="mx-auto max-w-[1240px] space-y-4"
    x-data="{
        modal: null,
        supplierId: @js($suppliers->first()?->id),
        productId: null,
        productName: '',
        productOpen: false,
        products: @js($products->map(fn ($p) => ['id' => $p->id, 'name' => $p->displayName(), 'unit' => $p->unit])->values()),
        get filteredProducts() {
            const q = this.productName.toLowerCase();
            return this.products.filter(p => p.name.toLowerCase().includes(q)).slice(0, 8);
        },
        pickProduct(p) { this.productId = p.id; this.productName = p.name; this.productOpen = false; },
    }"
    @keydown.escape.window="modal = null; productOpen = false"
>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-[20px] font-extrabold tracking-tight">Comparador de fornecedores</h1>
            <p class="mt-1 text-sm font-medium text-muted-foreground">
                Melhor preço atual por produto, economia contra o mais caro e histórico de cotações.
            </p>
            <i class="fillet mt-2" style="width:48px" aria-hidden="true"></i>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="modal = 'supplier'" class="inline-flex h-11 items-center rounded-[6px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Novo fornecedor</button>
            <button type="button" @click="modal = 'import'" class="inline-flex h-11 items-center rounded-[6px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Importar tabela</button>
            <button type="button" @click="modal = 'quote'" class="inline-flex h-11 items-center rounded-[6px] bg-primary px-4 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">Nova cotação</button>
        </div>
    </div>

    <form method="GET" action="{{ route('suppliers.index') }}" class="flex gap-2">
        <label class="flex h-[50px] flex-1 items-center gap-2.5 rounded-[6px] border border-border bg-card px-4 shadow-soft focus-within:border-accent-line">
            <svg class="h-[17px] w-[17px] shrink-0 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.35-4.35"/></svg>
            <input type="text" name="q" value="{{ $search }}" placeholder="Buscar produto cotado" aria-label="Buscar produto cotado" class="min-w-0 flex-1 border-0 bg-transparent py-3 text-[14px] font-semibold focus:outline-none">
        </label>
        <button type="submit" class="h-[50px] rounded-[6px] border border-input bg-card px-5 text-sm font-bold hover:bg-muted">Buscar</button>
        @if($search !== '')
            <a href="{{ route('suppliers.index') }}" class="inline-flex h-[50px] items-center rounded-[6px] px-3 text-sm font-bold text-primary-text hover:underline">Limpar</a>
        @endif
    </form>

    @if(empty($groups))
        <section class="rounded-[6px] border border-border bg-card px-[22px] py-10 text-center shadow-soft">
            <h2 class="text-[15.5px] font-extrabold">Nenhuma cotação ainda</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-muted-foreground">
                Registre o preço de um produto em dois fornecedores e o comparador aponta o melhor, a economia e o histórico.
            </p>
            <button type="button" @click="modal = 'quote'" class="mt-4 inline-flex h-11 items-center rounded-[6px] bg-primary px-5 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">Registrar primeira cotação</button>
        </section>
    @else
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach($groups as $group)
                <section class="min-w-0 rounded-[6px] border border-border bg-card px-[22px] py-4 shadow-soft" aria-label="Cotações de {{ $group['name'] }}">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="truncate text-[15.5px] font-extrabold">{{ $group['name'] }}</h2>
                            <p class="text-[12.5px] text-muted-foreground">por {{ $group['unit'] }} · {{ $group['latest_by_supplier']->count() }} fornecedor(es)</p>
                        </div>
                        @if($group['drop_percent'] !== null)
                            <span class="rounded-[8px] bg-[#DFF2E3] px-2.5 py-1 text-xs font-extrabold text-[#14532D]">
                                Caiu {{ number_format($group['drop_percent'], 1, ',', '.') }}% na última cotação
                            </span>
                        @endif
                    </div>

                    <div class="mt-3 flex flex-wrap items-end gap-x-3 gap-y-1">
                        <span class="text-[26px] font-extrabold leading-none tabular-nums">{{ Money::format($group['best']->price_cents) }}</span>
                        <span class="pb-0.5 text-sm font-bold text-[#14532D]">melhor em {{ $group['best']->supplier->name }}</span>
                        @if($group['savings_cents'] > 0)
                            <span class="pb-0.5 text-[12.5px] font-medium text-muted-foreground">
                                economia de {{ Money::format($group['savings_cents']) }} ({{ number_format($group['savings_percent'], 1, ',', '.') }}%) contra {{ $group['worst']->supplier->name }}
                            </span>
                        @endif
                    </div>

                    <ul class="mt-3 divide-y divide-border text-sm">
                        @foreach($group['latest_by_supplier'] as $quote)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                                <span class="font-semibold">
                                    {{ $quote->supplier->name }}
                                    @if($quote->id === $group['best']->id)
                                        <span class="ml-1 rounded-[8px] bg-[#DFF2E3] px-2 py-0.5 text-[10px] font-extrabold text-[#14532D]">MELHOR</span>
                                    @endif
                                    <span class="block text-[12px] font-medium text-muted-foreground">{{ $quote->quoted_at->format('d/m/Y') }}{{ $quote->source === 'csv' ? ' · tabela importada' : '' }}</span>
                                </span>
                                <strong class="tabular-nums">{{ Money::format($quote->price_cents) }}</strong>
                            </li>
                        @endforeach
                    </ul>

                    <details class="group mt-2">
                        <summary class="flex cursor-pointer list-none items-center justify-between py-2 text-sm font-extrabold">
                            Histórico ({{ $group['history']->count() }})
                            <span class="text-lg text-muted-foreground transition-transform rotate-90 group-open:-rotate-90" aria-hidden="true">›</span>
                        </summary>
                        <ul class="divide-y divide-border border-t border-border text-[13px]">
                            @foreach($group['history'] as $quote)
                                <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                    <span>{{ $quote->supplier->name }} <span class="text-muted-foreground">· {{ $quote->quoted_at->format('d/m/Y') }}</span></span>
                                    <span class="flex items-center gap-3">
                                        <strong class="tabular-nums">{{ Money::format($quote->price_cents) }}</strong>
                                        <form method="POST" action="{{ route('suppliers.quotes.destroy', $quote) }}" data-confirm="Remover esta cotação?" data-confirm-text="O histórico deste produto perde este registro." data-confirm-label="Remover" data-confirm-tone="danger">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="font-bold text-destructive hover:underline">Remover</button>
                                        </form>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                </section>
            @endforeach
        </div>
        <p class="text-[12.5px] text-muted-foreground">
            Alerta de queda a partir de {{ number_format($dropThreshold, 1, ',', '.') }}% contra a cotação anterior do mesmo fornecedor.
        </p>
    @endif

    {{-- Modal: nova cotação --}}
    <div x-show="modal === 'quote'" x-transition class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 sm:items-center" style="display:none" @click.self="modal = null" role="dialog" aria-modal="true" aria-label="Nova cotação">
        <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-[6px] border border-border bg-card p-6 shadow-float">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold tracking-tight">Nova cotação</h2>
                <button type="button" @click="modal = null" class="rounded-[6px] px-2.5 py-1 text-sm font-bold text-muted-foreground hover:bg-muted">Fechar</button>
            </div>
            @if($suppliers->isEmpty())
                <p class="mt-3 text-sm text-muted-foreground">Cadastre um fornecedor primeiro.</p>
                <button type="button" @click="modal = 'supplier'" class="mt-4 h-11 w-full rounded-[6px] bg-primary text-sm font-extrabold text-primary-foreground">Novo fornecedor</button>
            @else
                <form method="POST" action="{{ route('suppliers.quotes.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <span class="block text-xs font-bold" id="quote-supplier-label">Fornecedor</span>
                        <div class="mt-1.5 flex flex-wrap gap-2" role="radiogroup" aria-labelledby="quote-supplier-label">
                            @foreach($suppliers as $supplier)
                                <button type="button" role="radio" :aria-checked="supplierId === {{ $supplier->id }}" @click="supplierId = {{ $supplier->id }}"
                                    :class="supplierId === {{ $supplier->id }} ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-background hover:bg-muted'"
                                    class="h-10 rounded-[8px] border px-3.5 text-sm font-bold">{{ $supplier->name }}</button>
                            @endforeach
                        </div>
                        <input type="hidden" name="supplier_id" :value="supplierId">
                    </div>
                    <div class="relative">
                        <label for="quote_product" class="block text-xs font-bold">Produto</label>
                        <input id="quote_product" name="product_name" required autocomplete="off"
                            x-model="productName" @focus="productOpen = true" @input="productId = null; productOpen = true"
                            placeholder="Digite ou escolha do estoque"
                            class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm font-semibold">
                        <input type="hidden" name="product_id" :value="productId ?? ''">
                        <ul x-show="productOpen && filteredProducts.length > 0" class="absolute inset-x-0 top-full z-10 mt-1 max-h-56 overflow-y-auto rounded-[6px] border border-border bg-card shadow-float" role="listbox" aria-label="Produtos do estoque">
                            <template x-for="p in filteredProducts" :key="p.id">
                                <li>
                                    <button type="button" @click="pickProduct(p)" class="flex w-full items-center justify-between px-3.5 py-2.5 text-left text-sm font-semibold hover:bg-muted">
                                        <span x-text="p.name"></span>
                                        <span class="text-xs text-muted-foreground" x-text="p.unit"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                        <p class="mt-1 text-[12px] text-muted-foreground">Produto fora do estoque também entra, pelo nome.</p>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label for="quote_price" class="block text-xs font-bold">Preço (R$)</label>
                            <input id="quote_price" name="price" required inputmode="decimal" placeholder="0,00" class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 font-mono text-sm font-bold">
                        </div>
                        <div>
                            <label for="quote_unit" class="block text-xs font-bold">Unidade</label>
                            <input id="quote_unit" name="unit" placeholder="un" maxlength="16" class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm font-semibold">
                        </div>
                    </div>
                    <div>
                        <label for="quote_date" class="block text-xs font-bold">Data da cotação</label>
                        <input id="quote_date" name="quoted_at" type="date" value="{{ now()->toDateString() }}" class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm font-semibold">
                    </div>
                    <button type="submit" class="h-12 w-full rounded-[6px] bg-primary text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">Registrar cotação</button>
                </form>
            @endif
        </div>
    </div>

    {{-- Modal: novo fornecedor --}}
    <div x-show="modal === 'supplier'" x-transition class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 sm:items-center" style="display:none" @click.self="modal = null" role="dialog" aria-modal="true" aria-label="Novo fornecedor">
        <div class="w-full max-w-md rounded-[6px] border border-border bg-card p-6 shadow-float">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold tracking-tight">Novo fornecedor</h2>
                <button type="button" @click="modal = null" class="rounded-[6px] px-2.5 py-1 text-sm font-bold text-muted-foreground hover:bg-muted">Fechar</button>
            </div>
            <form method="POST" action="{{ route('suppliers.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="supplier_name" class="block text-xs font-bold">Nome</label>
                    <input id="supplier_name" name="name" required placeholder="Ex.: Distribuidora Central" class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm font-semibold">
                </div>
                <div>
                    <label for="supplier_contact" class="block text-xs font-bold">Contato (opcional)</label>
                    <input id="supplier_contact" name="contact" placeholder="WhatsApp, e-mail ou vendedor" class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
                </div>
                <button type="submit" class="h-12 w-full rounded-[6px] bg-primary text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">Salvar fornecedor</button>
            </form>
            @if($suppliers->isNotEmpty())
                <p class="mt-4 text-[12.5px] text-muted-foreground">Já cadastrados: {{ $suppliers->pluck('name')->implode(', ') }}.</p>
            @endif
        </div>
    </div>

    {{-- Modal: importar tabela --}}
    <div x-show="modal === 'import'" x-transition class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 sm:items-center" style="display:none" @click.self="modal = null" role="dialog" aria-modal="true" aria-label="Importar tabela de preços">
        <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-[6px] border border-border bg-card p-6 shadow-float">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold tracking-tight">Importar tabela de preços</h2>
                <button type="button" @click="modal = null" class="rounded-[6px] px-2.5 py-1 text-sm font-bold text-muted-foreground hover:bg-muted">Fechar</button>
            </div>
            <p class="mt-1 text-xs text-muted-foreground">
                Uma linha por cotação: <code>fornecedor;produto;unidade;preço;data</code>.
                Fornecedor novo é criado e produto com nome igual ao do estoque é vinculado.
            </p>
            <form method="POST" action="{{ route('suppliers.quotes.import') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="table_text" class="block text-xs font-bold">Colar tabela</label>
                    <textarea id="table_text" name="table_text" rows="6" placeholder="Distribuidora Central;Café coado;un;5,90;14/12/2026" class="mt-1 w-full rounded-[6px] border border-input bg-background px-3 py-2.5 font-mono text-[13px]"></textarea>
                </div>
                <div>
                    <label for="table_file" class="block text-xs font-bold">Ou arquivo CSV</label>
                    <input id="table_file" name="table_file" type="file" accept=".csv,.txt" class="mt-1 w-full text-sm">
                </div>
                <button type="submit" class="h-12 w-full rounded-[6px] bg-primary text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">Importar cotações</button>
            </form>
        </div>
    </div>
</div>
@endsection
