<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Domain\Model;

/**
 * What still has to be told about a change of a payment. Stored with the change, so an interruption in between loses nothing.
 *
 * @internal
 */
final readonly class PaymentFollowUp
{
    public function __construct(
        public PaymentStatus $from,
        public PaymentStatus $to,
        public bool $isLatest = true,
        public bool $completes = false,
        public bool $paysOrder = false,
    ) {
    }

    /**
     * @param array<string, mixed> $stored
     */
    public static function fromArray(array $stored): self
    {
        return new self(
            PaymentStatus::from((string) ($stored['from'] ?? '')),
            PaymentStatus::from((string) ($stored['to'] ?? '')),
            ($stored['latest'] ?? false) === true,
            ($stored['completes'] ?? false) === true,
            ($stored['pays_order'] ?? false) === true,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from->value,
            'to' => $this->to->value,
            'latest' => $this->isLatest,
            'completes' => $this->completes,
            'pays_order' => $this->paysOrder,
        ];
    }

    public function isUnpaid(): bool
    {
        return $this->isLatest && \in_array($this->to, [PaymentStatus::Failed, PaymentStatus::Expired, PaymentStatus::Cancelled], true);
    }
}
