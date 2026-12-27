<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Repository;

use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\Model\EInvoiceDelivery;

/**
 * @internal
 */
interface EInvoiceDeliveryRepositoryInterface
{
    public function byId(int $id): ?EInvoiceDelivery;

    public function forInvoice(string $invoiceId): ?EInvoiceDelivery;

    public function byMessage(string $channel, string $messageId): ?EInvoiceDelivery;

    /**
     * @param list<string> $invoiceIds
     *
     * @return array<string, EInvoiceDeliveryStatus> by invoice id
     */
    public function statusesOf(array $invoiceIds): array;

    /**
     * Queued or sent, and not touched since the given moment.
     *
     * @return list<EInvoiceDelivery>
     */
    public function unsettledSince(\DateTimeImmutable $before, int $limit): array;

    public function countFailed(): int;

    public function save(EInvoiceDelivery $delivery): void;
}
