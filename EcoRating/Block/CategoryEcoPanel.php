<?php
declare(strict_types=1);

namespace Mindzer\EcoRating\Block;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Mindzer\EcoRating\Model\EcoRatingCalculator;

class CategoryEcoPanel extends Template implements IdentityInterface
{
    private array $productTags = [];

    public function __construct(
        Context $context,
        private readonly Registry $registry,
        private readonly CollectionFactory $collectionFactory,
        private readonly EcoRatingCalculator $calculator,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getRatings(): array
    {
        $category = $this->registry->registry('current_category');
        if (!$category) {
            return [];
        }

        $storeId = (int) $this->_storeManager->getStore()->getId();
        $collection = $this->collectionFactory->create();
        $collection->addCategoryFilter($category)
            ->addStoreFilter($storeId)
            ->addAttributeToSelect(['name', 'material', 'weight', 'eco_collection', 'performance_fabric'])
            ->addAttributeToFilter('status', Status::STATUS_ENABLED)
            ->addAttributeToFilter('visibility', ['in' => [
                Visibility::VISIBILITY_IN_CATALOG,
                Visibility::VISIBILITY_BOTH,
            ]])
            ->setOrder('entity_id', 'ASC');

        // Keep the panel's original ID sequence while loading the product data together.
        $productIds = $collection->getAllIds();
        if (!$productIds) {
            return [];
        }

        $products = $collection->getItems();
        $ratings = [];
        foreach ($productIds as $productId) {
            if (!isset($products[$productId])) {
                continue;
            }
            $product = $products[$productId];
            $this->productTags[$productId] = Product::CACHE_TAG . '_' . $productId;
            $ratings[] = [
                'name' => (string) $product->getName(),
                'rating' => $this->calculator->calculate($product),
                'materials' => implode(', ', $this->calculator->getMaterials($product)),
            ];
        }

        return $ratings;
    }

    public function getIdentities(): array
    {
        $category = $this->registry->registry('current_category');
        if (!$category) {
            return [];
        }

        // Magento also invalidates a configurable parent's product tag when a child is saved.
        return array_merge([
            Category::CACHE_TAG . '_' . $category->getId(),
            Product::CACHE_PRODUCT_CATEGORY_TAG . '_' . $category->getId(),
        ], $this->productTags);
    }
}
