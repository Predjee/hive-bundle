<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce\Client;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * The REST API of WooCommerce, version 3. No answer, a server error and too many requests throw what the HTTP client throws, so the caller
 * comes back later.
 *
 * @internal
 */
final readonly class WooCommerceClient
{
    private const string API = '/wp-json/wc/v3/';

    private const int PER_PAGE = 100;

    private const int SECONDS = 20;

    private const int TOO_MANY = 429;

    public function __construct(
        private HttpClientInterface $http,
        private string $url,
        #[\SensitiveParameter]
        private string $key,
        #[\SensitiveParameter]
        private string $secret,
    ) {
    }

    /**
     * @param array<string, string|int> $query
     *
     * @return array<mixed>
     *
     * @throws WooCommerceRefusal
     * @throws ExceptionInterface
     */
    public function get(string $path, array $query = []): array
    {
        return $this->send('GET', $path, [
            'query' => $query,
        ]);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<mixed>
     *
     * @throws WooCommerceRefusal
     * @throws ExceptionInterface
     */
    public function post(string $path, array $body): array
    {
        return $this->send('POST', $path, [
            'json' => $body,
        ]);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<mixed>
     *
     * @throws WooCommerceRefusal
     * @throws ExceptionInterface
     */
    public function put(string $path, array $body): array
    {
        return $this->send('PUT', $path, [
            'json' => $body,
        ]);
    }

    /**
     * Every row, a page at a time.
     *
     * @param array<string, string|int> $query
     *
     * @return \Generator<int, array<string, mixed>>
     *
     * @throws WooCommerceRefusal
     * @throws ExceptionInterface
     */
    public function all(string $path, array $query = []): \Generator
    {
        $page = 0;
        do {
            /** @var list<array<string, mixed>> $rows */
            $rows = $this->get($path, [
                'per_page' => self::PER_PAGE,
                'page' => ++$page,
                'orderby' => 'id',
                'order' => 'asc',
            ] + $query);
            foreach ($rows as $row) {
                yield $row;
            }
        } while (\count($rows) === self::PER_PAGE);
    }

    public function orderUrl(int $id): string
    {
        return $this->url . '/wp-admin/admin.php?page=wc-orders&action=edit&id=' . $id;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<mixed>
     *
     * @throws WooCommerceRefusal
     * @throws ExceptionInterface
     */
    private function send(string $method, string $path, array $options): array
    {
        $response = $this->http->request($method, $this->url . self::API . $path, $options + [
            'auth_basic' => [$this->key, $this->secret],
            'timeout' => self::SECONDS,
            'max_duration' => self::SECONDS * 2,
        ]);
        $status = $response->getStatusCode();
        if ($status >= 400 && $status < 500 && $status !== self::TOO_MANY) {
            throw new WooCommerceRefusal(self::reason($status, $response->toArray(false)));
        }

        return $response->toArray();
    }

    /**
     * @param array<mixed> $answer
     */
    private static function reason(int $status, array $answer): string
    {
        if ($status === 401 || $status === 403) {
            return 'WooCommerce does not accept the API key, or it may not write.';
        }
        $message = $answer['message'] ?? null;

        return \is_string($message) ? 'WooCommerce says: ' . strip_tags($message) : \sprintf('WooCommerce answers with status %d.', $status);
    }
}
