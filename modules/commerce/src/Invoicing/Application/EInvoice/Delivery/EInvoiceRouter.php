<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Delivery;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Invoicing\Application\EInvoice\Channel\EInvoiceChannels;
use Yiggle\Hive\Invoicing\Application\EInvoice\EInvoiceDocumentFactory;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceGap;
use Yiggle\Hive\Invoicing\Domain\Model\EInvoiceDelivery;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;

/**
 * Finds the channel that reaches an invoice's buyer. A document that lacks what an e-invoice needs, or a buyer no
 * channel reaches, is not reached.
 *
 * @internal
 */
final readonly class EInvoiceRouter
{
    public function __construct(
        private EInvoiceDocumentFactory $documents,
        private EInvoiceChannels $channels,
        private ClockInterface $clock,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    public function document(InvoiceInterface $invoice): EInvoiceDocument
    {
        return $this->documents->create($invoice, $invoice->getOrder()?->getSubmission()->getForm()->getSubmissionSettings()->getLocale() ?? $this->defaultLocale);
    }

    /**
     * @throws EInvoiceDeliveryFailed when a channel could not look the buyer up
     */
    public function route(EInvoiceDocument $document, EInvoiceDelivery $delivery): void
    {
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
        $delivery->routed($route, $this->clock->now());
    }
}
