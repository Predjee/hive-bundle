<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Recommand;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;

/**
 * JSON over HTTPS with the team's API key. A server error or a lost connection may pass, so it is temporary; a refused
 * request will be refused again.
 *
 * @internal
 */
final readonly class RecommandClient
{
    private const int TIMEOUT_SECONDS = 30;

    public const int LOOKUP_TIMEOUT_SECONDS = 5;

    public function __construct(
        private HttpClientInterface $httpClient,
        private RecommandSettings $settings,
    ) {
    }

    /**
     * @return array<mixed>
     */
    public function get(string $path): array
    {
        return $this->request('GET', $path, []);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<mixed>
     */
    public function post(string $path, array $body, ?string $idempotencyKey = null, int $timeout = self::TIMEOUT_SECONDS): array
    {
        return $this->request('POST', $path, [
            'timeout' => $timeout,
            'json' => $body,
            'headers' => $idempotencyKey === null ? [] : [
                'Idempotency-Key' => $idempotencyKey,
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<mixed>
     */
    private function request(string $method, string $path, array $options): array
    {
        $this->settings->isEncrypted() || throw EInvoiceDeliveryFailed::permanently('The base_url of Recommand must start with https://.');
        try {
            $response = $this->httpClient->request($method, rtrim($this->settings->baseUrl, '/') . $path, [
                'timeout' => self::TIMEOUT_SECONDS,
                ...$options,
                'auth_basic' => [$this->settings->apiKey, $this->settings->apiSecret],
            ]);
            $status = $response->getStatusCode();
            $result = $response->toArray(false);
        } catch (ExceptionInterface $exception) {
            throw EInvoiceDeliveryFailed::temporarily('Recommand could not be reached: ' . $exception->getMessage(), $exception);
        }
        if ($status >= 500 || $status === 429) {
            throw EInvoiceDeliveryFailed::temporarily(\sprintf('Recommand answered %d: %s', $status, self::message($result)));
        }
        if ($status >= 400) {
            throw EInvoiceDeliveryFailed::permanently(\sprintf('Recommand refused the request (%d): %s', $status, self::message($result)));
        }

        return $result;
    }

    /**
     * @param array<mixed> $result
     */
    private static function message(array $result): string
    {
        $errors = $result['errors'] ?? $result['error'] ?? $result['message'] ?? '';

        return \is_string($errors) ? $errors : (string) json_encode($errors);
    }
}
