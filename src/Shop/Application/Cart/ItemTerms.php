<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;
use Yiggle\Hive\Shop\Domain\SaleTerms;

/**
 * On which terms items are sold and whether their prices include tax.
 *
 * @internal
 */
final readonly class ItemTerms
{
    public function __construct(
        private TermsRepositoryInterface $terms,
        private ShopSettingsRepositoryInterface $settings,
    ) {
    }

    /**
     * @param list<SellableItem> $items
     *
     * @return array<string, SaleTerms> by item id
     */
    public function of(array $items): array
    {
        $terms = $this->terms->ofProducts(array_values(array_unique(array_map(static fn (SellableItem $item): string => $item->product->id(), $items))));
        $sold = [];
        foreach ($items as $item) {
            $sold[$item->id] = SaleTerms::of($terms[$item->id] ?? null, $terms[$item->product->id()] ?? null);
        }

        return $sold;
    }

    /**
     * A shop for businesses only enters its prices without tax.
     */
    public function pricesIncludeTax(): bool
    {
        return $this->settings->find()?->tax()->buyers() !== Buyers::Businesses;
    }
}
