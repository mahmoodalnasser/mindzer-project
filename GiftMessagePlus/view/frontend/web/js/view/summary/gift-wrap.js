define([
    'Magento_Checkout/js/view/summary/abstract-total',
    'Magento_Checkout/js/model/totals'
], function (AbstractTotal, totals) {
    'use strict';

    return AbstractTotal.extend({
        defaults: {
            template: 'Mindzer_GiftMessagePlus/summary/gift-wrap'
        },

        getSegment: function () {
            return totals.getSegment('mindzer_giftwrap');
        },

        getValue: function (segment) {
            return this.getFormattedPrice(segment.value);
        }
    });
});
