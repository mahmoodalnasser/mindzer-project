window.initMindzerFrequentlyBoughtTogether = function () {
    'use strict';

    return {
        mainPrice: 0,
        quantity: 1,
        relatedPrices: {},
        selected: [],
        activeOptions: {},
        optionPrices: {},
        busy: false,
        error: '',
        errorMessage: '',

        init() {
            const config = JSON.parse(this.$el.dataset.config);
            this.mainPrice = config.mainPrice;
            this.relatedPrices = config.relatedPrices;
            this.errorMessage = config.errorMessage;
            this.setQuantity(this.productForm()?.elements.namedItem('qty')?.value);
        },

        productForm() {
            return document.getElementById('product_addtocart_form');
        },

        setQuantity(value) {
            const quantity = Number(value);
            this.quantity = quantity > 0 ? quantity : 1;
        },

        setOptionActive(detail) {
            this.activeOptions[detail.customOptionId] = detail.active;
        },

        formattedTotal() {
            const options = Object.keys(this.activeOptions).reduce((total, id) => {
                return total + (this.activeOptions[id] ? Number(this.optionPrices[id] || 0) : 0);
            }, 0);
            const extras = this.selected.reduce((total, id) => total + this.relatedPrices[id], 0);
            return hyva.formatPrice((this.mainPrice + options) * this.quantity + extras);
        },

        canAddSelection() {
            return !this.busy && this.selected.length > 0;
        },

        async addSelection() {
            const form = this.productForm();
            if (!this.canAddSelection() || !form || !form.reportValidity()) {
                return;
            }

            this.busy = true;
            this.error = '';
            try {
                const data = new FormData(form);
                data.set('form_key', hyva.getFormKey());
                data.set('related_product', this.selected.join(','));
                const response = await fetch(form.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    body: data
                });
                if (!response.ok || response.redirected) {
                    this.error = this.errorMessage;
                }
            } catch (error) {
                this.error = this.errorMessage;
            } finally {
                hyva.initMessages?.();
                hyva.setCookie('mage-cache-sessid', '', -1, true);
                window.dispatchEvent(new Event('reload-customer-section-data'));
                this.busy = false;
            }
        }
    };
};
