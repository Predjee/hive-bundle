<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application\Prepaid;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * All the ways of paying beforehand together, one after the other.
 *
 * @internal
 */
final readonly class PrepaidMoney
{
    /**
     * @param iterable<PrepaidMeansInterface> $means
     */
    public function __construct(
        #[AutowireIterator(PrepaidMeansInterface::class)]
        private iterable $means = [],
    ) {
    }

    /**
     * @return int what is left to pay online
     */
    public function hold(SubmissionInterface $submission, Money $total): int
    {
        $due = $total->minor;
        foreach ($this->means as $means) {
            $due -= $due > 0 ? $means->hold($submission, new Money($due, $total->currency)) : 0;
        }

        return $due;
    }

    public function settle(SubmissionInterface $submission): void
    {
        foreach ($this->means as $means) {
            $means->settle($submission);
        }
    }

    public function release(SubmissionInterface $submission): void
    {
        foreach ($this->means as $means) {
            $means->release($submission);
        }
    }

    public function giveBack(SubmissionInterface $submission, int $minor, string $key): void
    {
        foreach ($this->means as $means) {
            $part = min($minor, $means->paid($submission));
            if ($part > 0) {
                $means->giveBack($submission, $part, $key);
                $minor -= $part;
            }
        }
    }
}
