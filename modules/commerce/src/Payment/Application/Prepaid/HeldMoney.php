<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application\Prepaid;

use Yiggle\Hive\Discount\Application\DiscountCodeHolds;
use Yiggle\Hive\Discount\Application\DiscountCodeTaken;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What a submission keeps for itself while its payment is open: its discount code and what was paid before.
 *
 * @internal
 */
final readonly class HeldMoney
{
    public function __construct(
        private PrepaidMoney $prepaid = new PrepaidMoney(),
        private ?DiscountCodeHolds $discounts = null,
    ) {
    }

    /**
     * @return int what is left to pay online
     *
     * @throws DiscountCodeTaken
     */
    public function hold(SubmissionInterface $submission): int
    {
        $this->discounts?->renew($submission->getData());

        return $this->prepaid->hold($submission, new Money($submission->getTotalAmountMinor() ?? 0, $submission->getCurrency()));
    }

    public function settle(SubmissionInterface $submission): void
    {
        $this->prepaid->settle($submission);
    }

    /**
     * @param \Throwable|null $reason why the payment could not start; a code that somebody else took is not ours to give back
     */
    public function release(SubmissionInterface $submission, ?\Throwable $reason = null): void
    {
        if (! $reason instanceof DiscountCodeTaken) {
            $this->discounts?->release($submission->getData());
        }
        $this->prepaid->release($submission);
    }
}
