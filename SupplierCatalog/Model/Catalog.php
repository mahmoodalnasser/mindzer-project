<?php
declare(strict_types=1);

namespace Mindzer\SupplierCatalog\Model;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Locale\ResolverInterface;
use Psr\Http\Message\UriInterface;
use RuntimeException;

class Catalog
{
    private const CACHE_PREFIX = 'MINDZER_SUPPLIER_CATALOG_V2_';
    private const CACHE_LIFETIME = 300;
    private const MAX_PAGES = 100;
    private const REQUEST_BUDGET = 12.0;

    public function __construct(
        private readonly Config $config,
        private readonly CurlFactory $clientFactory,
        private readonly CacheInterface $cache,
        private readonly ResolverInterface $locale
    ) {
    }

    public function getProducts(): array
    {
        $endpoint = new Uri($this->config->getEndpoint());
        $this->validateUrl($endpoint);
        $token = $this->config->getToken();
        $key = $this->config->getPrivateKey();
        if ($token === '' || $key === '' || preg_match('/[\r\n]/', $token . $key)) {
            throw new RuntimeException('Supplier credentials are missing or invalid.');
        }

        $language = strtolower(strtok($this->locale->getLocale(), '_-') ?: 'en');
        $cacheId = self::CACHE_PREFIX . hash(
            'sha256',
            json_encode([(string) $endpoint, $token, $key, $language], JSON_THROW_ON_ERROR)
        );
        $cached = $this->cache->load($cacheId);
        if (is_string($cached)) {
            return json_decode($cached, true, flags: JSON_THROW_ON_ERROR);
        }

        $products = $this->fetchProducts($endpoint, $token, $key, $language);
        $this->cache->save(json_encode($products, JSON_THROW_ON_ERROR), $cacheId, [], self::CACHE_LIFETIME);

        return $products;
    }

    private function fetchProducts(UriInterface $endpoint, string $token, string $key, string $language): array
    {
        $products = [];
        $visited = [];
        $expectedTotal = null;
        $deadline = microtime(true) + self::REQUEST_BUDGET;
        $url = $endpoint;

        do {
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0 || isset($visited[(string) $url]) || count($visited) >= self::MAX_PAGES) {
                throw new RuntimeException('Supplier pagination did not finish within the request limits.');
            }
            $this->validateUrl($url, $endpoint);
            $visited[(string) $url] = true;

            $client = $this->clientFactory->create();
            $timeout = max(1, min(4000, (int) ($remaining * 1000)));
            $client->setOptions([
                CURLOPT_CONNECTTIMEOUT_MS => min(1500, $timeout),
                CURLOPT_TIMEOUT_MS => $timeout,
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            $client->setHeaders(['Accept' => 'application/json', 'Token' => $token, 'Private-Key' => $key]);
            $client->get((string) $url);
            $status = (int) $client->getStatus();
            if ($status !== 200) {
                throw new RuntimeException('Supplier returned an unsuccessful HTTP response.', $status);
            }

            $payload = json_decode($client->getBody(), true, flags: JSON_THROW_ON_ERROR);
            $products = array_merge($products, $this->readProducts($payload, $language));
            $total = $payload['total'] ?? $payload['meta']['total'] ?? null;
            if (is_int($total)) {
                $expectedTotal = $total;
            }
            $url = $this->getNextPage($payload, $client->getHeaders(), $url);
        } while ($url !== null);

        if ($expectedTotal !== null && count($products) !== $expectedTotal) {
            throw new RuntimeException('Supplier product count does not match the reported total.');
        }

        return $products;
    }

    private function readProducts(mixed $payload, string $language): array
    {
        if (!is_array($payload)) {
            throw new RuntimeException('Supplier response is not a product list.');
        }
        $rows = array_is_list($payload) ? $payload : ($payload['products'] ?? $payload['items'] ?? $payload['data'] ?? null);
        if (!is_array($rows) || !array_is_list($rows)) {
            throw new RuntimeException('Supplier response is not a product list.');
        }

        $products = [];
        foreach ($rows as $row) {
            $name = $row['name'] ?? null;
            if (is_array($name)) {
                $name = $name[$language] ?? $name['en'] ?? null;
            }
            $price = $row['price'] ?? null;
            if (!is_string($name) || trim($name) === '' || !is_numeric($price) || !is_finite((float) $price)
                || (float) $price < 0
            ) {
                throw new RuntimeException('A supplier product is missing a valid name or price.');
            }

            $currency = $row['currency'] ?? $payload['currency'] ?? '';
            $products[] = [
                'name' => $name,
                'price' => (string) $price,
                'currency' => is_string($currency) && preg_match('/^[A-Z]{3}$/', $currency) ? $currency : '',
            ];
        }

        return $products;
    }

    private function getNextPage(array $payload, array $headers, UriInterface $current): ?UriInterface
    {
        $next = $payload['next'] ?? $payload['links']['next'] ?? $payload['pagination']['next'] ?? null;
        if (is_string($next) && $next !== '') {
            return UriResolver::resolve($current, new Uri($next));
        }

        foreach (array_change_key_case($headers, CASE_LOWER) as $header => $value) {
            if ($header !== 'link') {
                continue;
            }
            foreach ((array) $value as $link) {
                if (preg_match('/<([^>]+)>\s*;\s*rel\s*=\s*"?next"?(?:\s*[,;]|\s*$)/i', $link, $matches)) {
                    return UriResolver::resolve($current, new Uri($matches[1]));
                }
            }
        }

        $page = $payload['meta']['page'] ?? null;
        $totalPages = $payload['meta']['total_pages'] ?? null;

        return is_int($page) && is_int($totalPages) && $page < $totalPages
            ? Uri::withQueryValue($current, 'page', (string) ($page + 1))
            : null;
    }

    private function validateUrl(UriInterface $url, ?UriInterface $origin = null): void
    {
        if ($url->getScheme() !== 'https' || $url->getHost() === '' || $url->getUserInfo() !== ''
            || $url->getFragment() !== ''
        ) {
            throw new RuntimeException('Supplier URLs must use HTTPS without user information or fragments.');
        }
        if ($origin !== null && ($url->getHost() !== $origin->getHost() || $url->getPort() !== $origin->getPort())) {
            throw new RuntimeException('Supplier pagination cannot change origin.');
        }
    }
}
