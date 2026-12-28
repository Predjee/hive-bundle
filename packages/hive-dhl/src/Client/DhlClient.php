<?php

declare(strict_types=1);

namespace Yiggle\HiveDhl\Client;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\HiveDhl\Account;
use Yiggle\HiveDhl\Dhl;

/**
 * The APIs of DHL Paket. Every way they can fail becomes a reason an editor can read.
 *
 * @internal
 */
final readonly class DhlClient
{
    public const string SHIPPING = '/parcel/de/shipping/v2/';

    public const string RETURNS = '/parcel/de/shipping/returns/v1/';

    private const string PRODUCTION = 'https://api-eu.dhl.com';

    private const string SANDBOX = 'https://api-sandbox.dhl.com';

    private const int SECONDS = 20;

    public function __construct(
        private HttpClientInterface $http,
        private Account $account,
    ) {
    }

    /**
     * @param array<string, string>     $query
     * @param array<string, mixed>|null $body
     * @param list<int>                 $accepted statuses that are an answer too, not a failure
     *
     * @return array<mixed>
     *
     * @throws ShippingFailed
     */
    public function ask(string $method, string $path, array $query = [], ?array $body = null, array $accepted = []): array
    {
        try {
            $response = $this->http->request($method, ($this->account->isSandbox ? self::SANDBOX : self::PRODUCTION) . $path, [
                'auth_basic' => [$this->account->username, $this->account->password],
                'headers' => [
                    'dhl-api-key' => $this->account->key,
                    'Accept' => 'application/json',
                    'Accept-Language' => 'en-US',
                ],
                'query' => $query,
                'timeout' => self::SECONDS,
                'max_duration' => self::SECONDS * 2,
                ...$body === null ? [] : [
                    'json' => $body,
                ],
            ]);
            $status = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (ExceptionInterface $exception) {
            throw self::failed('it does not answer. Try again in a moment.', $exception);
        }
        $decoded = json_decode($content, true);
        $answer = \is_array($decoded) ? $decoded : [];
        if ($status >= 400 && ! \in_array($status, $accepted, true)) {
            throw self::failed(self::reason($status, $answer));
        }

        return $answer;
    }

    /**
     * The label itself, which comes along as text.
     *
     * @throws ShippingFailed
     */
    public static function file(mixed $label): string
    {
        $content = \is_array($label) && \is_string($label['b64'] ?? null) ? base64_decode($label['b64'], true) : false;

        return $content === false || $content === '' ? throw self::failed('it gives no label file.') : $content;
    }

    public static function failed(string $reason, ?\Throwable $previous = null): ShippingFailed
    {
        return new ShippingFailed(Dhl::NAME, $reason, $previous);
    }

    /**
     * @param array<mixed> $answer
     */
    private static function reason(int $status, array $answer): string
    {
        return match (true) {
            $status === 401, $status === 403 => 'it does not accept the API key, or the user and password of the business customer portal.',
            $status === 429 => 'it was asked too much at once. Try again in a minute.',
            default => self::wrongIn($answer) ?? self::detailOf($answer) ?? \sprintf('it answers with status %d.', $status),
        };
    }

    /**
     * What is wrong with the parcel, with the field it is about. DHL adds warnings, which stop nothing.
     *
     * @param array<mixed> $answer
     */
    private static function wrongIn(array $answer): ?string
    {
        $item = \is_array($answer['items'] ?? null) ? $answer['items'][0] ?? null : null;
        $messages = \is_array($item) && \is_array($item['validationMessages'] ?? null) ? $item['validationMessages'] : [];
        $error = array_find($messages, static fn (mixed $message): bool => \is_array($message) && ($message['validationState'] ?? null) === 'Error');
        if (! \is_array($error) || ! \is_string($error['validationMessage'] ?? null)) {
            return null;
        }

        return $error['validationMessage'] . (\is_string($error['property'] ?? null) ? ' (' . $error['property'] . ')' : '');
    }

    /**
     * @param array<mixed> $answer
     */
    private static function detailOf(array $answer): ?string
    {
        $said = \is_array($answer['status'] ?? null) ? $answer['status'] : $answer;
        $detail = $said['detail'] ?? $said['title'] ?? null;

        return \is_string($detail) && $detail !== '' ? $detail : null;
    }
}
