{{-- Modal próprio de desconto da venda (atalhos rápidos, R$/%, preview e remoção) --}}
<div
    x-show="discountModalOpen"
    x-cloak
    x-transition.opacity
    style="display:none"
    class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 pb-24 sm:items-center sm:pb-4"
    @click.self="closeDiscountModal()"
    @keydown.escape.window="discountModalOpen && closeDiscountModal()"
>
    <section
        role="dialog"
        aria-modal="true"
        aria-labelledby="discount-modal-title"
        data-testid="discount-modal"
        class="w-full max-w-sm rounded-[6px] border border-border bg-card p-5 shadow-float"
    >
        <header class="flex items-center justify-between gap-2">
            <h2 id="discount-modal-title" class="text-[17px] font-semibold tracking-tight">Aplicar desconto</h2>
            <button type="button" @click="closeDiscountModal()" class="rounded-[6px] px-2.5 py-1 text-xs font-semibold text-muted-foreground hover:bg-muted hover:text-foreground">Fechar</button>
        </header>

        <div class="mt-3 flex items-center justify-between rounded-[6px] border border-border bg-background px-3.5 py-2.5 text-xs">
            <span class="text-muted-foreground">Subtotal da sacola</span>
            <strong class="font-semibold tabular-nums text-foreground" x-text="window.formatBrl(subtotalCents)"></strong>
        </div>

        <div class="mt-3.5">
            <span class="block text-xs font-semibold text-muted-foreground">Atalhos</span>
            <div class="mt-1.5 grid grid-cols-3 gap-2">
                <template x-for="pct in [5, 10, 15]" :key="pct">
                    <button
                        type="button"
                        @click="setDraftQuickDiscount(pct)"
                        :aria-pressed="draftDiscountMode === 'pct' && draftDiscountInput === String(pct) ? 'true' : 'false'"
                        :class="draftDiscountMode === 'pct' && draftDiscountInput === String(pct) ? 'border-accent-line bg-accent text-primary-text' : 'border-border bg-background text-foreground hover:bg-muted'"
                        class="h-10 rounded-[6px] border text-[13px] font-semibold tabular-nums"
                        x-text="pct + '%'"
                    ></button>
                </template>
            </div>
        </div>

        <form @submit.prevent="applyDiscountModal()" class="mt-3.5 space-y-3.5">
            <div>
                <label for="discount_modal_input" class="block text-xs font-semibold text-muted-foreground">Valor do desconto</label>
                <div class="mt-1.5 flex gap-1.5">
                    <input
                        id="discount_modal_input"
                        x-ref="discountField"
                        x-model="draftDiscountInput"
                        type="text"
                        inputmode="decimal"
                        placeholder="Ex.: 5,00"
                        data-testid="discount-input"
                        class="h-10 min-w-0 flex-1 rounded-[6px] border border-input bg-background px-3 text-[13px] font-semibold tabular-nums focus:border-accent-line focus:outline-none"
                    >
                    <button
                        type="button"
                        @click="draftDiscountMode = draftDiscountMode === 'brl' ? 'pct' : 'brl'"
                        aria-label="Alternar entre reais e percentual"
                        data-testid="discount-mode-toggle"
                        class="h-10 w-12 rounded-[6px] border border-input bg-muted text-[13px] font-semibold hover:bg-secondary"
                        x-text="draftDiscountMode === 'brl' ? 'R$' : '%'"
                    ></button>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-border pt-3 text-xs">
                <span class="text-muted-foreground">Total com desconto</span>
                <strong class="text-sm font-semibold tabular-nums text-foreground" data-testid="discount-preview-total" x-text="window.formatBrl(Math.max(0, subtotalCents - draftDiscountCents))"></strong>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <button
                    type="button"
                    x-show="discountCents > 0"
                    @click="clearDiscount()"
                    data-testid="discount-remove"
                    class="h-10 rounded-[6px] border border-input bg-background px-3.5 text-[13px] font-semibold text-muted-foreground hover:bg-muted hover:text-destructive"
                    style="display:none"
                >Remover</button>
                <button
                    type="submit"
                    data-testid="discount-apply"
                    class="h-10 flex-1 rounded-[6px] bg-primary px-4 text-[13px] font-semibold text-primary-foreground hover:bg-primary-hover"
                >Aplicar desconto</button>
            </div>
        </form>
    </section>
</div>
