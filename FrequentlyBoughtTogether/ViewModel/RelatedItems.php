<?php
declare(strict_types=1);

namespace Mindzer\FrequentlyBoughtTogether\ViewModel;

use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class RelatedItems implements ArgumentInterface
{
    private const LIMIT = 3;

    public function __construct(private readonly StockRegistryInterface $stockRegistry)
    {
    }

    public function forCart(iterable $products): array
    {
        $items = [];
        foreach ($products as $product) {
            if (!$product->isSaleable() || $product->isComposite() || $product->getRequiredOptions()) {
                continue;
            }

            // Match the quantity Magento uses when adding a related product by ID.
            $stock = $this->stockRegistry->getStockItem((int) $product->getId(), $product->getStore()->getWebsiteId());
            $quantity = (float) $stock->getMinSaleQty();
            $items[] = ['product' => $product, 'quantity' => $quantity > 0 ? $quantity : 1.0];
            if (count($items) === self::LIMIT) {
                break;
            }
        }

        return $items;
    }
}
