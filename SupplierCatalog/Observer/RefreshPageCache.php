<?php
declare(strict_types=1);

namespace Mindzer\SupplierCatalog\Observer;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\PageCache\Model\Cache\Type;

class RefreshPageCache implements ObserverInterface
{
    public function __construct(private readonly TypeListInterface $cacheTypes)
    {
    }

    public function execute(Observer $observer): void
    {
        // Product pages may have been cached before the supplier block was enabled.
        $this->cacheTypes->cleanType(Type::TYPE_IDENTIFIER);
    }
}
