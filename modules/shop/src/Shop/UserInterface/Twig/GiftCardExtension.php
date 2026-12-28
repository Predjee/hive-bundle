<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Shop\Application\GiftCard\CardOfOrder;

/**
 * `hive_paid_with_card(submissionUuid)`: the gift card that paid an order, and how much of it.
 *
 * @internal
 */
final class GiftCardExtension extends AbstractExtension
{
    public function __construct(
        private readonly CardOfOrder $cards,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_paid_with_card', $this->cards->of(...)),
        ];
    }
}
