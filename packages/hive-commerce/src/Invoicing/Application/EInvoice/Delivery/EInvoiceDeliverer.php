<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Delivery;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\Channel\EInvoiceChannels;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\Model\EInvoiceDelivery;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\EInvoiceDeliveryRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;

/**
 * Sends an issued invoice over the first channel that reaches its buyer, once. The route is looked up when the
 * invoice is issued, before the mail that links it goes out; a buyer no channel reaches gets the e-invoice by mail.
 *
 * @internal
 */
final readonly class EInvoiceDeliverer
{
    private const string KEY_PREFIX = 'hive-invoice-';

    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private EInvoiceDeliveryRepositoryInterface $deliveries,
        private EInvoiceRouter $router,
        private EInvoiceChannels $channels,
        private EInvoiceMailFallback $fallback,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Decides whether the mail that links the invoice carries the e-invoice; a lookup that failed leaves it out.
     *
     * @return bool whether it still has to be sent
     */
    public function route(InvoiceInterface $invoice): bool
    {
        $delivery = $this->deliveries->forInvoice($invoice->getId()) ?? EInvoiceDelivery::queue($invoice->getId(), $this->clock->now());
        if (! $delivery->isPending()) {
            return false;
        }
        try {
            $this->router->route($this->router->document($invoice), $delivery);
        } catch (EInvoiceDeliveryFailed $failure) {
            $this->failed($delivery, $failure);
        }
        $delivery->fallBackToMail();
        $this->deliveries->save($delivery);

        return $delivery->isPending();
    }

    /**
     * @return bool whether a temporary failure may be tried again
     */
    public function deliver(string $invoiceId): bool
    {
        $invoice = $this->invoices->find($invoiceId) ?? throw EInvoiceDeliveryFailed::temporarily('The invoice is not stored yet.');
        $delivery = $this->deliveries->forInvoice($invoiceId) ?? EInvoiceDelivery::queue($invoiceId, $this->clock->now());
        if (! $delivery->isPending()) {
            return false;
        }
        $retry = false;
        try {
            $this->send($invoice, $delivery);
        } catch (EInvoiceDeliveryFailed $failure) {
            $retry = $this->failed($delivery, $failure);
        }
        $this->fallback->save($delivery);

        return $retry;
    }

    private function send(InvoiceInterface $invoice, EInvoiceDelivery $delivery): void
    {
        $document = $this->router->document($invoice);
        if ($delivery->route() === null) {
            $this->router->route($document, $delivery);
        }
        $route = $delivery->route();
        if ($route === null || ! $delivery->isPending()) {
            return;
        }
        $receipt = $this->channels->get($route->channel)->send($document, $route, self::KEY_PREFIX . $invoice->getId());
        $delivery->sent($route, $receipt, $this->clock->now());
    }

    /**
     * @return bool whether it may be tried again
     */
    private function failed(EInvoiceDelivery $delivery, EInvoiceDeliveryFailed $failure): bool
    {
        if ($failure->isTemporary()) {
            return $delivery->attemptFailed($failure->getMessage(), $this->clock->now());
        }
        $delivery->failed($failure->getMessage(), $this->clock->now());

        return false;
    }
}
