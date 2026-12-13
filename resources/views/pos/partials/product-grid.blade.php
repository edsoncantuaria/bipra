{{-- Grade densa de produtos: foto real quando houver ou nenhuma (sem placeholder de letra) --}}
<div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4" x-show="filteredProducts.length > 0" style="display:none" aria-label="Catálogo de produtos" data-testid="product-grid">
    <template x-for="product in filteredProducts" :key="product.id">
        <button
            type="button"
            @click="addProduct(product)"
            :disabled="product.track_stock && product.stock_qty <= 0"
            :class="qtyInCart(product.id) > 0 ? 'border-accent-line bg-accent' : 'border-border hover:border-accent-line hover:bg-accent'"
            class="relative flex min-h-[88px] flex-col items-start justify-between gap-1.5 rounded-[6px] border bg-card p-3 text-left transition active:scale-[0.985] disabled:opacity-55"
        >
            <span
                x-show="qtyInCart(product.id) > 0"
                class="badge-in absolute top-2.5 right-2.5 flex h-[22px] min-w-[22px] items-center justify-center rounded-[4px] bg-primary px-1.5 text-[11.5px] font-semibold text-primary-foreground tabular-nums"
                x-text="qtyInCart(product.id) + '×'"
                style="display:none"
            ></span>
            <img x-show="product.photo_url" :src="product.photo_url" alt="" class="produto-foto" style="display:none">
            <span class="block w-full pr-8">
                <span x-show="product.variant || product.sku" class="block truncate font-mono text-[10.5px] text-muted-foreground max-sm:hidden" x-text="product.variant ? product.variant + (product.sku ? ' · ' + product.sku : '') : (product.sku || '')" style="display:none"></span>
                <span class="line-clamp-2 block text-[13px] font-semibold leading-snug tracking-tight text-foreground" x-text="product.display_name"></span>
            </span>
            <span class="mt-auto flex w-full flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5 pt-1">
                <span class="text-[15px] font-semibold tabular-nums tracking-tight text-foreground" x-text="window.formatBrl(product.price_cents)"></span>
                <span x-show="product.track_stock && product.stock_qty <= 0" class="text-[11px] font-medium text-muted-foreground" style="display:none">Sem estoque</span>
                <span x-show="product.track_stock && product.stock_qty > 0 && product.low_stock" class="text-[11px] font-semibold text-warning" x-text="'Restam ' + product.stock_qty" style="display:none"></span>
                <span x-show="product.track_stock && !(product.stock_qty <= 0) && !product.low_stock" class="text-[11px] font-medium text-muted-foreground tabular-nums" x-text="product.stock_qty + ' un'" style="display:none"></span>
            </span>
        </button>
    </template>
</div>

<template x-if="filteredProducts.length === 0">
    <div class="rounded-[6px] border border-border bg-card p-8 text-center">
        <div class="text-[14px] font-semibold">Nada encontrado para <span class="text-primary-text" x-text="'“' + search.trim() + '”'"></span>.</div>
        <p class="mt-1 text-[13px] text-muted-foreground">Ajuste a busca ou a categoria para continuar vendendo.</p>
        <button type="button" @click="search = ''; selectedCategory = 'all'; activeResult = 0; $refs.searchInput.focus()" class="mt-3 inline-flex h-10 items-center rounded-[6px] bg-muted px-4 text-[13px] font-semibold hover:bg-secondary">Limpar busca</button>
    </div>
</template>
