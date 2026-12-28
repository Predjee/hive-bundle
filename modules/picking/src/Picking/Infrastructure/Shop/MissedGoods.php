<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Infrastructure\Shop;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Picking\Application\Orders\AllOrders;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\FulfilmentRemarkInterface;

/**
 * Tells who sees the order what somebody could not find on the shelf, as the stock said it was there.
 *
 * @internal
 */
final readonly class MissedGoods implements FulfilmentRemarkInterface
{
    public function __construct(
        private PickRoundRepositoryInterface $rounds,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function remarkOn(string $orderId, string $locale): ?string
    {
        $missed = $this->rounds->missedOf(AllOrders::idIn(ShopOrders::KEY, $orderId));

        return $missed === [] ? null : $this->translator->trans('yiggle_hive.picking.missed', [
            '%items%' => implode(', ', array_map(static fn (int|string $label, int $units): string => $units . ' × ' . $label, array_keys($missed), $missed)),
        ], 'admin', $locale);
    }
}
