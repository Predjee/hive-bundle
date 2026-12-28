<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Domain\Model;

/**
 * @internal
 */
final readonly class PaymentLeftOpen
{
    private const int FIRST_SECONDS = 600;

    private const int SECONDS = 3600;

    /**
     * @param \DateTimeImmutable|null $openSince null when Hive itself still has something to finish
     */
    public function __construct(
        public string $id,
        public ?\DateTimeImmutable $openSince,
        public ?\DateTimeImmutable $checkedAt,
    ) {
    }

    /**
     * The provider is asked each time after twice as long, so not all day about one that stays open for days.
     */
    public function isDue(\DateTimeImmutable $now): bool
    {
        if ($this->checkedAt === null) {
            return true;
        }
        $wait = $this->openSince === null ? self::SECONDS : max(self::FIRST_SECONDS, $this->checkedAt->getTimestamp() - $this->openSince->getTimestamp());

        return $now->getTimestamp() - $this->checkedAt->getTimestamp() >= $wait;
    }
}
