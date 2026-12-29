<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * Only the bundle implements this interface, so a minor release may add methods.
 *
 * @phpstan-type RefundLine array{line: int, quantity: int, grossMinor: int, taxMinor: int}
 * @api
 * @use-only
 */
interface RefundInterface
{
    public function getId(): string;

    public function getOrder(): OrderInterface;

    /**
     * Null when the customer paid by transfer or by hand, and the seller pays back the same way.
     */
    public function getPayment(): ?SubmissionPaymentInterface;

    /**
     * 1 for the first refund, 2 for the second.
     */
    public function getSequence(): int;

    public function getIdempotencyKey(): string;

    /**
     * Made at the payment provider itself, outside the admin.
     */
    public function isMadeAtProvider(): bool;

    /**
     * It sends back a payment the order does not keep, instead of order lines.
     */
    public function isOfExtraPayment(): bool;

    public function getAmount(): Money;

    public function getAmountMinor(): int;

    /**
     * Per order line id.
     *
     * @return list<RefundLine>
     */
    public function getLines(): array;

    /**
     * Per order line id.
     *
     * @return array<int, int>
     */
    public function getQuantities(): array;

    /**
     * Whoever made it wanted the places it was for to go to somebody else.
     */
    public function releasesPlaces(): bool;

    public function getStatus(): RefundStatus;

    public function getProviderReference(): ?string;

    public function getRequestedAt(): \DateTimeImmutable;

    public function getSettledAt(): ?\DateTimeImmutable;
}
