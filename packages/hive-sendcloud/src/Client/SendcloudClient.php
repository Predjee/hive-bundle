<?php

declare(strict_types=1);

namespace Yiggle\HiveSendcloud\Client;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\HiveSendcloud\Sendcloud;

/**
 * The API of Sendcloud, version 3. Every way it can fail becomes a reason an editor can read.
 *
 * @internal
 */
final readonly class SendcloudClient
{
    private const string HOST = 'https://panel.sendcloud.sc';

    private const string API = self::HOST . '/api/v3/';

    private const int SECONDS = 20;

    public function __construct(
        private HttpClientInterface $http,
        #[\SensitiveParameter]
        private string $key,
        #[\SensitiveParameter]
        private string $secret,
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->key !== '' && $this->secret !== '';
    }

    /**
     * @param array<string, mixed> $query
     *
     * @throws ShippingFailed
     */
    public function get(string $path, array $query = [], int $seconds = self::SECONDS): Answer
    {
        return $this->send('GET', $path, [
            'query' => $query,
        ], $seconds);
    }

    /**
     * @param array<string, mixed> $body
     * @param list<int>            $accepted statuses that are an answer too, not a failure
     *
     * @throws ShippingFailed
     */
    public function post(string $path, array $body = [], array $accepted = []): Answer
    {
        return $this->send('POST', $path, $body === [] ? [] : [
            'json' => $body,
        ], self::SECONDS, $accepted);
    }

    /**
     * @param list<int> $accepted statuses that are an answer too, not a failure
     *
     * @throws ShippingFailed
     */
    public function patch(string $path, array $accepted = []): Answer
    {
        return $this->send('PATCH', $path, [], self::SECONDS, $accepted);
    }

    /**
     * A document Sendcloud named in an answer. The keys only go to Sendcloud itself.
     *
     * @throws ShippingFailed
     */
    public function file(string $url, string $mimeType): string
    {
        if (! str_starts_with($url, self::HOST . '/')) {
            throw self::failed('the label is somewhere else than at Sendcloud.');
        }
        try {
            return $this->http->request('GET', $url, [
                'auth_basic' => [$this->key, $this->secret],
                'headers' => [
                    'Accept' => $mimeType,
                ],
                'timeout' => self::SECONDS,
            ])->getContent();
        } catch (ExceptionInterface $exception) {
            throw self::failed('the label could not be downloaded. Try again in a moment.', $exception);
        }
    }

    public static function failed(string $reason, ?\Throwable $previous = null): ShippingFailed
    {
        return new ShippingFailed(Sendcloud::NAME, $reason, $previous);
    }

    /**
     * @param array<string, mixed> $options
     * @param list<int>            $accepted
     *
     * @throws ShippingFailed
     */
    private function send(string $method, string $path, array $options, int $seconds, array $accepted = []): Answer
    {
        try {
            $response = $this->http->request($method, self::API . $path, $options + [
                'auth_basic' => [$this->key, $this->secret],
                'headers' => [
                    'Accept' => 'application/json',
                ],
                'timeout' => $seconds,
                'max_duration' => $seconds * 2,
            ]);
            $status = $response->getStatusCode();
            $answer = $response->getContent(false) === '' ? [] : $response->toArray(false);
        } catch (ExceptionInterface $exception) {
            throw self::failed('it does not answer. Try again in a moment.', $exception);
        }
        if ($status >= 400 && ! \in_array($status, $accepted, true)) {
            throw self::failed(self::reason($status, $answer));
        }

        return new Answer($status, match (true) {
            \is_array($answer['data'] ?? null) => $answer['data'],
            $status < 400 => $answer,
            default => [],
        });
    }

    /**
     * @param array<mixed> $answer
     */
    private static function reason(int $status, array $answer): string
    {
        return match (true) {
            $status === 401, $status === 403 => 'it does not accept the API keys.',
            $status === 429 => 'it was asked too much at once. Try again in a minute.',
            default => self::firstOf($answer['errors'] ?? null) ?? \sprintf('it answers with status %d.', $status),
        };
    }

    /**
     * The first error in words, with the field it is about.
     */
    public static function firstOf(mixed $errors): ?string
    {
        $error = \is_array($errors) ? $errors[0] ?? null : null;
        if (! \is_array($error)) {
            return null;
        }
        $detail = $error['detail'] ?? $error['title'] ?? null;
        $field = \is_array($error['source'] ?? null) ? $error['source']['pointer'] ?? null : null;

        return \is_string($detail) ? $detail . (\is_string($field) ? ' (' . trim($field, '/') . ')' : '') : null;
    }
}
