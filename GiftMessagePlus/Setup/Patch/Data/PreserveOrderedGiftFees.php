<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class PreserveOrderedGiftFees implements DataPatchInterface
{
    public function __construct(private readonly ModuleDataSetupInterface $setup)
    {
    }

    public function apply(): self
    {
        $db = $this->setup->getConnection();
        $orders = $this->setup->getTable('sales_order');
        $addresses = $this->setup->getTable('quote_address');
        // Older installations retained the display amount on the submitted quote address.
        // Recover it only when the retained address still matches the order.
        $db->query("UPDATE {$orders} o JOIN {$addresses} a ON a.quote_id = o.quote_id
            AND a.address_type = IF(o.is_virtual, 'billing', 'shipping')
            SET o.mindzer_giftwrap_amount = a.mindzer_giftwrap_amount,
                o.base_mindzer_giftwrap_amount = ROUND(a.mindzer_giftwrap_amount / o.base_to_order_rate, 4)
            WHERE a.mindzer_giftwrap_amount > 0 AND o.mindzer_giftwrap_amount = 0
            AND a.grand_total = o.grand_total AND o.base_to_order_rate > 0");
        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
