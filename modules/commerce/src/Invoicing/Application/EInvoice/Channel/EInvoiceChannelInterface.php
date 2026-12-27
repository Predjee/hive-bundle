<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Channel;

use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceReceipt;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceRoute;

/**
 * A network an e-invoice can go out over, such as Peppol or a national one. Tag it with `#[AsEInvoiceChannel]`; the
 * channels are asked by priority and the first that reaches the buyer sends.
 *
 * @api
 */
interface EInvoiceChannelInterface
{
    /**
     * Null when this channel does not reach the buyer. Asked while the invoice is issued, before the mail that links it
     * goes out: answer within a few seconds.
     *
     * @throws EInvoiceDeliveryFailed when the buyer could not be looked up
     */
    public function reach(EInvoiceDocument $document): ?EInvoiceRoute;

    /**
     * Sending twice with the same key sends once.
     *
     * @throws EInvoiceDeliveryFailed
     */
    public function send(EInvoiceDocument $document, EInvoiceRoute $route, string $idempotencyKey): EInvoiceReceipt;

    /**
     * Asked for a sent document whose final status has not come in.
     *
     * @throws EInvoiceDeliveryFailed temporarily when the channel could not be asked
     */
    public function status(string $messageId): EInvoiceDeliveryStatus;
}
