<?php
declare(strict_types=1);

namespace Mindzer\EcoRating\Model;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Framework\App\CacheInterface;

class EcoRatingCalculator
{
    private const MIN_WEIGHT_KG = 0.1;
    private const DEFAULT_CO2_PER_KG = 6.0;
    private const ECO_COLLECTION_MULTIPLIER = 0.6;
    private const PERFORMANCE_FABRIC_MULTIPLIER = 1.15;
    private const MIN_CONFIDENCE = 0.5;
    private const LOW_CONFIDENCE_PENALTY = 1.1;
    private const CONFIDENCE_CACHE_VERSION = 'MINDZER_ECO_RATING_CONFIDENCE_V1';
    private const CONFIDENCE_CACHE_LIFETIME = 604800;
    private const MATERIAL_CO2_PER_KG = [
        'organic cotton' => 2.0,
        'hemp' => 1.8,
        'bamboo' => 2.2,
        'recycled' => 2.5,
        'linen' => 2.6,
        'cotton' => 4.5,
        'wool' => 5.5,
        'fleece' => 6.5,
        'cocona® performance fabric' => 6.0,
        'polyester' => 8.0,
        'nylon' => 8.5,
        'spandex' => 8.5,
        'lycra®' => 8.5,
        'lumatech™' => 9.0,
        'heattec®' => 9.0,
        'cooltech™' => 9.0,
        'evercool™' => 9.0,
        'microfiber' => 8.0,
        'mesh' => 7.5,
        'leather' => 11.0,
        'metal' => 10.0,
        'plastic' => 9.5,
    ];

    private const THRESHOLDS = [
        'A' => 4.0,
        'B' => 6.0,
        'C' => 7.2,
        'D' => 8.1,
    ];

    public function __construct(
        private readonly EmissionCalculator $emissionCalculator,
        private readonly CacheInterface $cache
    ) {
    }

    public function calculate(ProductInterface $product): string
    {
        $variants = [$product];
        if ($product->getTypeId() === Configurable::TYPE_CODE) {
            $variants = $product->getTypeInstance()->getUsedProductCollection($product)
                ->addAttributeToSelect(['material', 'weight'])
                ->addFilterByRequiredOptions()
                ->setStoreId($product->getStoreId())
                ->getItems() ?: [$product];
        }

        $parentMaterials = $this->getMaterials($product);
        $scores = [];
        foreach ($variants as $variant) {
            $materials = $variant === $product ? $parentMaterials : ($this->getMaterials($variant) ?: $parentMaterials);
            $weight = max((float) $variant->getWeight(), self::MIN_WEIGHT_KG);
            $scores[] = $this->getCo2PerKg($materials) * $weight;
        }

        $co2 = array_sum($scores) / count($scores);
        if ((bool) $product->getData('eco_collection')) {
            $co2 *= self::ECO_COLLECTION_MULTIPLIER;
        }
        if ((bool) $product->getData('performance_fabric')) {
            $co2 *= self::PERFORMANCE_FABRIC_MULTIPLIER;
        }

        $rating = $this->getRating($co2);
        $penalizedRating = $this->getRating($co2 * self::LOW_CONFIDENCE_PENALTY);
        // Confidence only determines whether the penalty applies.
        if ($rating === $penalizedRating) {
            return $rating;
        }

        return $this->hasLowConfidence($co2, (string) $product->getSku()) ? $penalizedRating : $rating;
    }

    private function hasLowConfidence(float $co2, string $sku): bool
    {
        $key = self::CONFIDENCE_CACHE_VERSION . '_' . hash('sha256', pack('E', $co2) . $sku);
        $cached = $this->cache->load($key);
        if ($cached === '0' || $cached === '1') {
            return $cached === '1';
        }

        $lowConfidence = $this->emissionCalculator->calculate($co2, $sku) < self::MIN_CONFIDENCE;
        $this->cache->save(
            $lowConfidence ? '1' : '0',
            $key,
            [self::CONFIDENCE_CACHE_VERSION],
            self::CONFIDENCE_CACHE_LIFETIME
        );

        return $lowConfidence;
    }

    private function getRating(float $co2): string
    {
        foreach (self::THRESHOLDS as $rating => $limit) {
            if ($co2 <= $limit) {
                return $rating;
            }
        }

        return 'E';
    }

    public function getMaterials(ProductInterface $product): array
    {
        $value = (string) $product->getData('material');
        if ($value === '') {
            return [];
        }

        $labels = [];
        foreach (explode(',', $value) as $optionId) {
            $label = $product->getResource()->getAttribute('material')->getSource()->getOptionText($optionId);
            if ($label) {
                $labels[] = html_entity_decode((string) $label, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        return $labels;
    }

    private function getCo2PerKg(array $materials): float
    {
        if (!$materials) {
            return self::DEFAULT_CO2_PER_KG;
        }

        $factors = array_map(
            static fn (string $m): float => self::MATERIAL_CO2_PER_KG[mb_strtolower($m)] ?? self::DEFAULT_CO2_PER_KG,
            $materials
        );

        return array_sum($factors) / count($factors);
    }
}
