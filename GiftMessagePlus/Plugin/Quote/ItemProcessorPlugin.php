<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Plugin\Quote;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type\AbstractType;
use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\Processor;
use Mindzer\GiftMessagePlus\Model\Config;

/**
 * Copies the gift message and gift wrap choice from the add-to-cart request to the cart item.
 */
class ItemProcessorPlugin
{
    private const GIFT_OPTION = 'mindzer_gift_choices';

    public function __construct(
        private readonly Config $config
    ) {
    }

    public function afterPrepareForCartAdvanced(
        AbstractType $subject,
        mixed $result,
        DataObject $request,
        Product $product
    ): mixed {
        if (!is_array($result)) {
            return $result;
        }

        [$message, $wrap] = $this->getChoices($request);
        $hasGift = ($message !== '' || $wrap) && $this->config->isEnabled((int) $product->getStoreId());

        foreach ($result as $candidate) {
            if ($hasGift && !$candidate->getParentProductId()) {
                // Magento compares product options before reusing an existing cart line.
                $candidate->addCustomOption(self::GIFT_OPTION, hash('sha256', (int) $wrap . ':' . $message));
            } elseif ($candidate->getCustomOption(self::GIFT_OPTION)) {
                $options = $candidate->getCustomOptions();
                unset($options[self::GIFT_OPTION]);
                $candidate->setCustomOptions($options);
            }
        }

        return $result;
    }

    public function afterRepresentProduct(Item $item, bool $matches): bool
    {
        // Older gifted lines have gift data but lack the option used for matching.
        if (!$matches || $item->getOptionByCode(self::GIFT_OPTION)) {
            return $matches;
        }

        return (string) $item->getData('mindzer_gift_message') === ''
            && !(bool) $item->getData('mindzer_gift_wrap');
    }

    public function afterPrepare(
        Processor $subject,
        mixed $result,
        Item $item,
        DataObject $request
    ): void {
        if ($item->getParentItem()) {
            return;
        }

        $quote = $item->getQuote();
        $storeId = (int) ($quote ? $quote->getStoreId() : $item->getStoreId());
        if (!$this->config->isEnabled($storeId)) {
            return;
        }

        [$message, $wrap] = $this->getChoices($request);
        $item->setData('mindzer_gift_message', $message === '' ? null : $message);
        $item->setData('mindzer_gift_wrap', (int) $wrap);
    }

    private function getChoices(DataObject $request): array
    {
        $message = $request->getData('mindzer_gift_message');
        $message = is_string($message) ? mb_substr(trim($message), 0, Config::MAX_MESSAGE_LENGTH) : '';

        return [$message, in_array($request->getData('mindzer_gift_wrap'), [true, 1, '1'], true)];
    }
}
