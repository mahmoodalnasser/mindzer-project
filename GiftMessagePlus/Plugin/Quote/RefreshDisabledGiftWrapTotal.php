<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Plugin\Quote;

use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Cart\CartTotalRepository;
use Magento\Quote\Model\Quote;
use Mindzer\GiftMessagePlus\Model\Config;
use Mindzer\GiftMessagePlus\Model\Total\Quote\GiftWrapFee;

class RefreshDisabledGiftWrapTotal
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly Config $config
    ) {
    }

    public function beforeGet(CartTotalRepository $subject, $cartId): void
    {
        $quote = $this->cartRepository->getActive($cartId);
        if (!$quote instanceof Quote || $this->config->isEnabled((int) $quote->getStoreId())) {
            return;
        }

        $address = $quote->isVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress();
        if ((float) $address->getData(GiftWrapFee::AMOUNT_FIELD) > 0) {
            // Refresh this response without saving a quote during a totals read.
            $quote->setTotalsCollectedFlag(false)->collectTotals();
        }
    }
}
