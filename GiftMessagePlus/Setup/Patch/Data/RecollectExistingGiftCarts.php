<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Setup\Patch\Data;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class RecollectExistingGiftCarts implements DataPatchInterface
{
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    public function apply(): void
    {
        $connection = $this->resource->getConnection();
        $wrappedQuotes = $connection->select()
            ->from($this->resource->getTableName('quote_item'), 'quote_id')
            ->where('mindzer_gift_wrap = ?', 1);

        $connection->update(
            $this->resource->getTableName('quote'),
            ['trigger_recollect' => 1],
            ['is_active = ?' => 1, "entity_id IN ($wrappedQuotes)"]
        );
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
