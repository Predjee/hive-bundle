<?php

declare(strict_types=1);

namespace Yiggle\HiveMyParcel\Client;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\HiveMyParcel\MyParcel;

/**
 * The API of MyParcel. Every way it can fail becomes a reason an editor can read.
 *
 * @internal
 */
final readonly class MyParcelClient
{
    private const string API = 'https://api.myparcel.nl/';

    private const string SHIPMENT = 'application/vnd.shipment+json;version=1.1;charset=utf-8';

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
     * @param array<string, scalar> $query
     *
     * @return array<mixed> what MyParcel put under `data`
     *
     * @throws ShippingFailed
     */
    public function get(string $path, array $query = [], int $seconds = self::SECONDS): array
    {
        return self::data($this->send('GET', $path, [
            'query' => $query,
        ], $seconds));
    }

    /**
     * It is a concept until its label is asked for, and costs nothing until the carrier has the parcel.
     *
     * @param array<string, mixed> $shipment
     *
     * @throws ShippingFailed
     */
    public function announce(array $shipment): string
    {
        $data = self::data($this->send('POST', 'shipments', [
            'json' => [
                'data' => [
                    'shipments' => [$shipment],
                ],
            ],
            'headers' => [
                'Content-Type' => self::SHIPMENT,
            ],
        ]));
        $id = \is_array($data['ids'] ?? null) && \is_array($data['ids'][0] ?? null) ? $data['ids'][0]['id'] ?? null : null;

        return \is_int($id) ? (string) $id : throw self::failed('it does not say which parcel this is.');
    }

    /**
     * @throws ShippingFailed
     */
    public function label(string $id): string
    {
        $label = $this->send('GET', 'shipment_labels/' . rawurlencode($id), [
            'query' => [
                'format' => 'A6',
            ],
            'headers' => [
                'Accept' => 'application/pdf',
            ],
        ]);

        return str_starts_with($label, '%PDF') ? $label : throw self::failed('it gives no label file.');
    }

    /**
     * Only a concept can be removed. One with a label stays, and is never charged when nobody hands it in.
     *
     * @throws ShippingFailed when MyParcel cannot be reached
     */
    public function remove(string $id): void
    {
        $this->send('DELETE', 'shipments/' . rawurlencode($id), accepted: [404, 409, 422]);
    }

    public static function failed(string $reason, ?\Throwable $previous = null): ShippingFailed
    {
        return new ShippingFailed(MyParcel::NAME, $reason, $previous);
    }

    /**
     * @param array<string, mixed> $options
     * @param list<int>            $accepted statuses that are an answer too, not a failure
     *
     * @throws ShippingFailed
     */
    private function send(string $method, string $path, array $options = [], int $seconds = self::SECONDS, array $accepted = []): string
    {
        $headers = \is_array($options['headers'] ?? null) ? $options['headers'] : [];
        try {
            $response = $this->http->request($method, self::API . $path, [
                ...$options,
                'headers' => $headers + [
                    'Authorization' => 'basic ' . base64_encode($this->key),
                    'User-Agent' => 'YiggleHive/1.0',
                    'Accept' => 'application/json',
                ],
                'timeout' => $seconds,
                'max_duration' => $seconds * 2,
            ]);
            $status = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (ExceptionInterface $exception) {
            throw self::failed('it does not answer. Try again in a moment.', $exception);
        }
        if ($status >= 400 && ! \in_array($status, $accepted, true)) {
            throw self::failed(self::reason($status, $content));
        }

        return $content;
    }

    /**
     * @return array<mixed>
     */
    private static function data(string $content): array
    {
        $answer = json_decode($content, true);

        return \is_array($answer) && \is_array($answer['data'] ?? null) ? $answer['data'] : [];
    }

    private static function reason(int $status, string $content): string
    {
        return match (true) {
            $status === 401, $status === 403 => 'it does not accept the API key.',
            $status === 402 => 'it wants this label to be paid first. Do that in MyParcel, or have your account changed to paying afterwards.',
            $status === 429 => 'it was asked too much at once. Try again in a minute.',
            default => self::saidIn(json_decode($content, true)) ?? \sprintf('it answers with status %d.', $status),
        };
    }

    /**
     * What MyParcel wrote for people, else its message.
     */
    private static function saidIn(mixed $answer): ?string
    {
        if (! \is_array($answer)) {
            return null;
        }
        $message = $answer['message'] ?? null;

        return self::humanIn($answer) ?? (\is_string($message) && $message !== '' ? $message : null);
    }

    /**
     * It stands at another depth for each kind of error.
     *
     * @param array<mixed> $answer
     */
    private static function humanIn(array $answer): ?string
    {
        $human = $answer['human'] ?? null;
        $said = \is_array($human) ? $human[0] ?? null : $human;
        if (\is_string($said) && $said !== '') {
            return $said;
        }
        foreach (array_filter($answer, \is_array(...)) as $part) {
            $said = self::humanIn($part);
            if ($said !== null) {
                return $said;
            }
        }

        return null;
    }
}
