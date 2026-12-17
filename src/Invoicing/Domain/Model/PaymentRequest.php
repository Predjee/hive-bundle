<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

/**
 * What an invoice issued before the money came in asks the customer to pay, by when and with which reference.
 *
 * @internal
 */
final readonly class PaymentRequest
{
    public const int MAX_TERM_DAYS = 365;

    public const int MAX_REFERENCE_LENGTH = 40;

    public \DateTimeImmutable $dueDate;

    /**
     * @param \DateTimeImmutable $issueDate midnight of the seller's day the invoice is issued on
     */
    public function __construct(
        \DateTimeImmutable $issueDate,
        public int $termDays,
        public string $reference,
    ) {
        if ($termDays < 0 || $termDays > self::MAX_TERM_DAYS) {
            throw new \InvalidArgumentException('A payment term is 0 to 365 days.');
        }
        if ($reference === '' || \strlen($reference) > self::MAX_REFERENCE_LENGTH) {
            throw new \InvalidArgumentException('A payment reference holds 1 to 40 characters.');
        }
        $this->dueDate = $issueDate->modify(\sprintf('+%d days', $termDays));
    }
}
