<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard;

use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;

/**
 * The gift card that paid an order.
 *
 * @internal
 */
final readonly class CardOfOrder
{
    public function __construct(
        private GiftCardRepositoryInterface $cards,
    ) {
    }

    /**
     * @return array{card: GiftCard, minor: int}|null
     */
    public function of(string $submissionUuid): ?array
    {
        $card = array_find($this->cards->usedFor($submissionUuid), static fn (GiftCard $card): bool => $card->paidFor($submissionUuid) > 0);

        return $card === null ? null : [
            'card' => $card,
            'minor' => $card->paidFor($submissionUuid),
        ];
    }
}
