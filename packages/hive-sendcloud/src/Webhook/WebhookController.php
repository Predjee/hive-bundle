<?php

declare(strict_types=1);

namespace Yiggle\HiveSendcloud\Webhook;

use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shop\Application\Shipping\ParcelNewsInterface;
use Yiggle\HiveSendcloud\ParcelStates;
use Yiggle\HiveSendcloud\Sendcloud;

/**
 * Sendcloud says where a parcel is.
 *
 * @internal
 */
#[AsController]
final readonly class WebhookController
{
    private const string PARCEL_MOVED = 'parcel_status_changed';

    /**
     * From here on a timestamp is in milliseconds.
     */
    private const int MILLISECONDS = 100_000_000_000;

    public function __construct(
        private ParcelNewsInterface $news,
        private ClockInterface $clock,
        #[\SensitiveParameter]
        private string $webhookKey,
    ) {
    }

    #[Route('/_hive/sendcloud', name: 'hive_sendcloud_webhook', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        if (! hash_equals(hash_hmac('sha256', $request->getContent(), $this->webhookKey), strtolower((string) $request->headers->get('Sendcloud-Signature')))) {
            throw new AccessDeniedHttpException();
        }
        $told = $request->toArray();
        $parcel = $told['parcel'] ?? null;
        if (($told['action'] ?? null) === self::PARCEL_MOVED && \is_array($parcel) && ($parcel['is_return'] ?? false) !== true) {
            $this->take($parcel, $told['carrier_status_change_timestamp'] ?? $told['timestamp'] ?? null);
        }

        // Also for a parcel of another shop on the same account.
        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * @param array<mixed> $parcel
     */
    private function take(array $parcel, mixed $timestamp): void
    {
        $status = \is_array($parcel['status'] ?? null) ? $parcel['status']['message'] ?? null : null;
        $state = \is_string($status) ? ParcelStates::of($status) : null;
        $reference = $parcel['shipment_uuid'] ?? null;
        if ($state !== null && \is_string($reference)) {
            $this->news->tell(Sendcloud::NAME, $reference, $state, $this->moment($timestamp));
        }
    }

    private function moment(mixed $timestamp): \DateTimeImmutable
    {
        if (! is_numeric($timestamp)) {
            return $this->clock->now();
        }
        $seconds = (int) $timestamp > self::MILLISECONDS ? intdiv((int) $timestamp, 1000) : (int) $timestamp;

        return $this->clock->now()->setTimestamp($seconds);
    }
}
