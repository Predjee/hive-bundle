<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Payment\Application\Prepaid\PrepaidMeansInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Pays an order with the gift card its cart had.
 *
 * @internal
 */
final readonly class GiftCardPayments implements PrepaidMeansInterface
{
    /**
     * With the answers of the order; it starts with "fw:", so it is no question of the form.
     */
    public const string FIELD = 'fw:gift_card';

    public function __construct(
        private GiftCardRepositoryInterface $cards,
        private ClockInterface $clock,
    ) {
    }

    #[\Override]
    public function hold(SubmissionInterface $submission, Money $due): int
    {
        return $this->with($submission, fn (GiftCard $card): int => $card->hold($submission->getUuid(), $due, $this->clock->now())) ?? 0;
    }

    #[\Override]
    public function settle(SubmissionInterface $submission): void
    {
        $this->with($submission, fn (GiftCard $card) => $card->settle($submission->getUuid(), $this->clock->now()));
    }

    #[\Override]
    public function release(SubmissionInterface $submission): void
    {
        $this->with($submission, fn (GiftCard $card) => $card->release($submission->getUuid(), $this->clock->now()));
    }

    #[\Override]
    public function paid(SubmissionInterface $submission): int
    {
        $id = self::cardOf($submission);

        return $id === null ? 0 : $this->cards->get($id)?->paidFor($submission->getUuid()) ?? 0;
    }

    #[\Override]
    public function giveBack(SubmissionInterface $submission, int $minor, string $key): void
    {
        $this->with($submission, fn (GiftCard $card) => $card->giveBack($submission->getUuid(), $minor, $key, $this->clock->now()));
    }

    /**
     * @template T
     *
     * @param callable(GiftCard): T $change
     *
     * @return T|null
     */
    private function with(SubmissionInterface $submission, callable $change): mixed
    {
        $id = self::cardOf($submission);

        return $id === null ? null : $this->cards->change($id, $change);
    }

    private static function cardOf(SubmissionInterface $submission): ?string
    {
        foreach ($submission->getData() as $answers) {
            if (\is_array($answers) && \is_string($answers[self::FIELD] ?? null)) {
                return $answers[self::FIELD];
            }
        }

        return null;
    }
}
