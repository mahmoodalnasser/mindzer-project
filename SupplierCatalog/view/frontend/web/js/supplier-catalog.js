window.initMindzerSupplierCatalog = function () {
    'use strict';

    return {
        status: 'loading',
        products: [],

        async init() {
            try {
                const response = await fetch(this.$el.dataset.catalogUrl, {
                    credentials: 'same-origin',
                    headers: {Accept: 'application/json'}
                });
                if (!response.ok) {
                    this.status = 'unavailable';
                    return;
                }

                const data = await response.json();
                this.products = data.products;
                this.status = this.products.length ? 'ready' : 'empty';
            } catch {
                this.status = 'unavailable';
            }
        }
    };
};
