<?php
declare(strict_types=1);

namespace Mindzer\SupplierCatalog\Controller\Products;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Mindzer\SupplierCatalog\Model\Catalog;
use Mindzer\SupplierCatalog\Model\Config;
use Psr\Log\LoggerInterface;
use Throwable;

class Index implements HttpGetActionInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly Catalog $catalog,
        private readonly JsonFactory $jsonFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        $result->setHeader('Cache-Control', 'no-store', true);
        if (!$this->config->isEnabled()) {
            return $result->setHttpResponseCode(404)->setData(['available' => false]);
        }

        try {
            return $result->setData(['available' => true, 'products' => $this->catalog->getProducts()]);
        } catch (Throwable $error) {
            $this->logger->warning('Supplier catalog request failed.', [
                'type' => $error::class,
                'code' => $error->getCode(),
            ]);

            return $result->setHttpResponseCode(503)->setData(['available' => false]);
        }
    }
}
