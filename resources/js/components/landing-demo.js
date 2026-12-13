/* Demo interativo da registradora na landing: três produtos reais do seeder
   que somam no visor principal e alimentam a fita térmica serrilhada ao vivo. */

const DEMO_ITEMS = {
    1: { cents: 650, code: '01' },
    6: { cents: 700, code: '02' },
    11: { cents: 450, code: '03' },
};

export const landingDemo = (labels = {}) => ({
    picks: {},
    labels,

    add(id) {
        this.picks[id] = (this.picks[id] || 0) + 1;
    },

    qty(id) {
        return this.picks[id] || 0;
    },

    get itemCount() {
        return Object.values(this.picks).reduce((sum, qty) => sum + qty, 0);
    },

    get totalCents() {
        return Object.entries(this.picks).reduce(
            (sum, [id, qty]) => sum + (DEMO_ITEMS[Number(id)]?.cents || 0) * qty,
            0,
        );
    },

    get lines() {
        return Object.entries(this.picks)
            .filter(([, qty]) => qty > 0)
            .map(([id, qty]) => {
                const numId = Number(id);
                const cents = (DEMO_ITEMS[numId]?.cents || 0) * qty;
                return {
                    id: numId,
                    qty,
                    name: this.labels[numId] || `#${numId}`,
                    subtotal: (cents / 100).toLocaleString('pt-BR', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                    }),
                };
            });
    },

    reset() {
        this.picks = {};
    },
});
