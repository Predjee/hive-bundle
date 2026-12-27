<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe\Client;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * @internal
 */
final readonly class StripeClient
{
    /**
     * The shape of the answers this package was written for, whatever the account is set to.
     */
    private const string VERSION = '2025-03-31.basil';

    private const string URL = 'https://api.stripe.com/v1/';

    private const int SECONDS = 20;

    public function __construct(
        private HttpClientInterface $http,
        #[\SensitiveParameter]
        private string $key,
    ) {
    }

    public function isConfigured(): bool
    {
        return trim($this->key) !== '';
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return array<string, mixed>
     *
     * @throws \RuntimeException
     */
    public function get(string $path, array $query = []): array
    {
        return $this->ask('GET', $path, [
            'query' => $query,
        ]);
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     *
     * @throws \RuntimeException
     */
    public function post(string $path, array $fields = [], ?string $idempotencyKey = null): array
    {
        return $this->ask('POST', $path, [
            'body' => $fields,
            'headers' => $idempotencyKey === null ? [] : [
                'Idempotency-Key' => $idempotencyKey,
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function ask(string $method, string $path, array $options): array
    {
        $options['headers'] = [
            'Stripe-Version' => self::VERSION,
            ...\is_array($options['headers'] ?? null) ? $options['headers'] : [],
        ];
        try {
            $response = $this->http->request($method, self::URL . $path, [
                'auth_bearer' => $this->key,
                'timeout' => self::SECONDS,
                ...$options,
            ]);
            $answer = $response->toArray(false);
            $isRefused = $response->getStatusCode() >= 400;
        } catch (ExceptionInterface $exception) {
            throw new \RuntimeException('Stripe gives no answer.', 0, $exception);
        }
        if ($isRefused) {
            $error = \is_array($answer['error'] ?? null) ? $answer['error'] : [];

            throw new StripeRefusal(\is_string($error['message'] ?? null) ? $error['message'] : 'Stripe refused the request.');
        }

        /** @var array<string, mixed> $answer */
        return $answer;
    }
}
