import { describe, expect, it } from 'vitest';
import { cartActions } from './cart';

function createTerminal() {
    return {
        discountMode: 'brl',
        discountInput: '',
        discountModalOpen: false,
        draftDiscountMode: 'brl',
        draftDiscountInput: '',
        cart: [],
        $nextTick: (fn) => fn(),
        $refs: { discountField: { focus: () => {} } },
        ...cartActions,
    };
}

describe('discount modal flow', () => {
    it('opens with the applied discount as draft and applies on command', () => {
        const terminal = createTerminal();
        terminal.discountMode = 'pct';
        terminal.discountInput = '10';

        terminal.openDiscountModal();
        expect(terminal.discountModalOpen).toBe(true);
        expect(terminal.draftDiscountMode).toBe('pct');
        expect(terminal.draftDiscountInput).toBe('10');

        terminal.draftDiscountInput = '2,00';
        terminal.draftDiscountMode = 'brl';
        terminal.applyDiscountModal();
        expect(terminal.discountModalOpen).toBe(false);
        expect(terminal.discountMode).toBe('brl');
        expect(terminal.discountInput).toBe('2,00');
    });

    it('toggles a quick percentage shortcut in the draft', () => {
        const terminal = createTerminal();

        terminal.setDraftQuickDiscount(10);
        expect(terminal.draftDiscountMode).toBe('pct');
        expect(terminal.draftDiscountInput).toBe('10');

        terminal.setDraftQuickDiscount(10);
        expect(terminal.draftDiscountInput).toBe('');

        terminal.setDraftQuickDiscount(5);
        expect(terminal.draftDiscountInput).toBe('5');
    });

    it('closing the modal discards the draft but keeps the applied discount', () => {
        const terminal = createTerminal();
        terminal.discountInput = '1,50';
        terminal.openDiscountModal();
        terminal.draftDiscountInput = '9';

        terminal.closeDiscountModal();
        expect(terminal.discountModalOpen).toBe(false);
        expect(terminal.discountInput).toBe('1,50');
        expect(terminal.draftDiscountInput).toBe('9');
    });

    it('removing the discount clears it and closes the modal', () => {
        const terminal = createTerminal();
        terminal.discountModalOpen = true;
        terminal.discountMode = 'pct';
        terminal.discountInput = '10';

        terminal.clearDiscount();
        expect(terminal.discountInput).toBe('');
        expect(terminal.discountMode).toBe('brl');
        expect(terminal.discountModalOpen).toBe(false);
        expect(terminal.draftDiscountInput).toBe('');
    });

    it('clearing the bag closes the modal and resets the draft', () => {
        const terminal = createTerminal();
        terminal.discountModalOpen = true;
        terminal.draftDiscountMode = 'pct';
        terminal.draftDiscountInput = '10';

        terminal.clearCart();
        expect(terminal.discountModalOpen).toBe(false);
        expect(terminal.draftDiscountMode).toBe('brl');
        expect(terminal.draftDiscountInput).toBe('');
        expect(terminal.discountInput).toBe('');
    });
});
