<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Delivery;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Invoicing\Application\EInvoice\Channel\EInvoiceChannels;
use Yiggle\Hive\Invoicing\Application\EInvoice\EInvoiceDocumentFactory;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceGap;
use Yiggle\Hive\Invoicing\Domain\Model\EInvoiceDelivery;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\EInvoiceDeliveryRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;

/**
 * Sends an issued invoice over the first channel that reaches its buyer, once. A buyer no channel reaches keeps the
 * e-invoice in the mail.
 *
 * @internal
 */
final readonly class EInvoiceDeliverer
{
    private const string KEY_PREFIX = 'hive-invoice-';

    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private EInvoiceDeliveryRepositoryInterface $deliveries,
        private EInvoiceDocumentFactory $documents,
        private EInvoiceChannels $channels,
        private ClockInterface $clock,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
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

        try {
            $this->send($invoice, $delivery);
        } catch (EInvoiceDeliveryFailed $failure) {
            $retry = $failure->isTemporary() && $delivery->attemptFailed($failure->getMessage(), $this->clock->now());
            if (! $failure->isTemporary()) {
                $delivery->failed($failure->getMessage(), $this->clock->now());
            }
            $this->deliveries->save($delivery);

            return $retry;
        }
        $this->deliveries->save($delivery);

        return false;
    }

    private function send(InvoiceInterface $invoice, EInvoiceDelivery $delivery): void
    {
        $locale = $invoice->getOrder()?->getSubmission()->getForm()->getLocale() ?? $this->defaultLocale;
        $document = $this->documents->create($invoice, $locale);
        $gaps = array_filter($document->gaps(), static fn (EInvoiceGap $gap): bool => $gap !== EInvoiceGap::BuyerElectronicAddressMissing);
        if ($gaps !== []) {
            $delivery->notReached('Incomplete: ' . implode(', ', array_map(static fn (EInvoiceGap $gap): string => $gap->value, $gaps)), $this->clock->now());

            return;
        }
        $route = $this->channels->route($document);
        if ($route === null) {
            $delivery->notReached(null, $this->clock->now());

            return;
        }
        $receipt = $this->channels->get($route->channel)->send($document, $route, self::KEY_PREFIX . $invoice->getId());
        $delivery->sent($route, $receipt, $this->clock->now());
    }
}
