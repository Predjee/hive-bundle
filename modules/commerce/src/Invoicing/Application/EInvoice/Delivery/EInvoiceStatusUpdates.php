<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Delivery;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\Channel\EInvoiceChannels;
use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message\SendEInvoice;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceStatusUpdate;
use Yiggle\Hive\Invoicing\Domain\Repository\EInvoiceDeliveryRepositoryInterface;

/**
 * Brings deliveries up to date: from a channel's webhook, and on schedule for the ones still unsettled, which a lost
 * webhook or a passing failure left behind.
 *
 * @internal
 */
final readonly class EInvoiceStatusUpdates
{
    private const string UNSETTLED_AFTER = '-15 minutes';

    private const int BATCH = 100;

    public function __construct(
        private EInvoiceDeliveryRepositoryInterface $deliveries,
        private EInvoiceChannels $channels,
        private MessageBusInterface $bus,
        private EInvoiceMailFallback $fallback,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return bool whether a delivery took it
     */
    public function apply(string $channel, EInvoiceStatusUpdate $update): bool
    {
        $delivery = $this->deliveries->byMessage($channel, $update->messageId);
        if ($delivery === null) {
            return false;
        }
        $delivery->update($update, $this->clock->now());
        $this->fallback->save($delivery);

        return true;
    }

    public function reconcile(): void
    {
        foreach ($this->deliveries->unsettledSince($this->clock->now()->modify(self::UNSETTLED_AFTER), self::BATCH) as $delivery) {
            $channel = $delivery->channel();
            $messageId = $delivery->messageId();
            if ($delivery->isPending() || $channel === null || $messageId === null) {
                $this->bus->dispatch(new SendEInvoice($delivery->invoiceId()));
                continue;
            }

            try {
                $this->apply($channel, new EInvoiceStatusUpdate($messageId, $this->channels->get($channel)->status($messageId)));
            } catch (EInvoiceDeliveryFailed $failure) {
                $this->logger->warning('E-invoice status could not be asked: {reason}', [
                    'reason' => $failure->getMessage(),
                    'invoice' => $delivery->invoiceId(),
                ]);
            }
        }
    }
}
