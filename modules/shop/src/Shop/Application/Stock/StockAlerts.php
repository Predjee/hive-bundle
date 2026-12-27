<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Website\ProductPagesInterface;
use Yiggle\Hive\Shop\Application\Cart\SellableItems;
use Yiggle\Hive\Shop\Domain\Model\StockAlert;
use Yiggle\Hive\Shop\Domain\Repository\StockAlertRepositoryInterface;

/**
 * *Mail me when it is back*, once per address and item.
 *
 * @internal
 */
final readonly class StockAlerts
{
    public function __construct(
        private StockAlertRepositoryInterface $alerts,
        private StockAlertMailerInterface $mailer,
        private SellableItems $items,
        private ProductPagesInterface $pages,
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.shop.stock_alerts')]
        private bool $isOffered = true,
    ) {
    }

    /**
     * False when the item is not for sale here, or can be ordered at once.
     *
     * @param string $site scheme and host the mail links to
     */
    public function ask(string $productId, string $itemId, string $email, string $locale, string $site): bool
    {
        $item = $this->isOffered ? $this->items->one($productId, $itemId, $locale) : null;
        if ($item?->isSoldOut() !== true) {
            return false;
        }
        $this->alerts->add(new StockAlert($productId, $itemId, mb_strtolower($email), $locale, $site, $this->clock->now()));

        return true;
    }

    /**
     * Mails everybody who waits for an item that can be ordered now. Each is forgotten once their mail is out, so one that fails is the only
     * one tried again.
     */
    public function tell(string $productId, string $itemId): void
    {
        $byLocale = [];
        foreach ($this->alerts->ofItem($itemId) as $alert) {
            $byLocale[$alert->getLocale()][] = $alert;
        }
        foreach ($byLocale as $locale => $alerts) {
            $item = $this->items->one($productId, $itemId, $locale);
            if ($item?->isSoldOut() === false) {
                $this->mail($alerts, $item->name(), $this->pages->path($productId, $itemId === $productId ? null : $itemId, $locale) ?? '/');
            }
        }
    }

    /**
     * @param list<StockAlert> $alerts
     */
    private function mail(array $alerts, string $name, string $path): void
    {
        foreach ($alerts as $alert) {
            $this->mailer->mail($alert, $name, $alert->getSite() . $path);
            $this->alerts->remove($alert);
        }
    }

    /**
     * Also what came back without a change of its stock, such as units of an order that was never paid.
     */
    public function tellAll(): void
    {
        foreach ($this->alerts->awaited() as $itemId => $productId) {
            $this->tell($productId, $itemId);
        }
    }
}
