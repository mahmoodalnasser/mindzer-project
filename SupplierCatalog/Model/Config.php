<?php
declare(strict_types=1);

namespace Mindzer\SupplierCatalog\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\ScopeInterface;

class Config implements ArgumentInterface
{
    private const PREFIX = 'mindzer_supplier_catalog/general/';

    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->config->isSetFlag(self::PREFIX . 'enabled', ScopeInterface::SCOPE_STORE);
    }

    public function getEndpoint(): string
    {
        return trim((string) $this->config->getValue(self::PREFIX . 'endpoint', ScopeInterface::SCOPE_STORE));
    }

    public function getToken(): string
    {
        return $this->getSecret('token');
    }

    public function getPrivateKey(): string
    {
        return $this->getSecret('private_key');
    }

    private function getSecret(string $field): string
    {
        $encrypted = (string) $this->config->getValue(self::PREFIX . $field, ScopeInterface::SCOPE_STORE);

        return $encrypted === '' ? '' : trim($this->encryptor->decrypt($encrypted));
    }
}
