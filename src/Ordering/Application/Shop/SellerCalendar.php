<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Shop;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;

/**
 * @internal
 */
final readonly class SellerCalendar
{
    public function __construct(
        private ShopSettingsRepositoryInterface $shops,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    /**
     * Midnight of the seller's current day, in the shop's time zone.
     */
    public function today(): \DateTimeImmutable
    {
        $now = $this->clock->now();

        return $this->shops->find()?->calendarDay($now) ?? $now->setTime(0, 0);
    }
}
