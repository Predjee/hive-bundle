<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shop\Domain\Repository\StockAlertRepositoryInterface;

/**
 * What people wait for, so somebody knows what to order first. A product that is gone is left out.
 *
 * @internal
 */
final readonly class WantedItems
{
    public function __construct(
        private StockAlertRepositoryInterface $alerts,
        private ProductViewsInterface $products,
        private SiteClock $clock,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param string $locale of the names; the rest is in the language of the admin
     *
     * @return list<array{id: string, opens: string, label: string, sub: string, badges: list<array{tone: string, text: string}>}>
     */
    public function rows(string $locale, string $adminLocale): array
    {
        $wanted = $this->alerts->wanted();
        $products = $wanted === [] ? [] : $this->products->ofProducts(array_values(array_unique(array_column($wanted, 'productId'))), $locale);
        $rows = [];
        foreach ($wanted as $item) {
            $product = $products[$item['productId']] ?? null;
            if ($product !== null) {
                $shown = array_find($product->items(), static fn (ProductView $one): bool => $one->itemId() === $item['itemId']) ?? $product;
                $rows[] = [
                    'id' => $item['itemId'],
                    'opens' => $item['productId'],
                    'label' => Joined::with(' · ', array_unique([$product->name(), $shown->isVariant() ? $shown->variantLabel() : null])),
                    'sub' => Joined::with(' · ', [$shown->sku(), $this->translator->trans('yiggle_hive.shop.wanted.since', [
                        '{date}' => $this->clock->dateText($item['since'], $adminLocale),
                    ], 'admin', $adminLocale)]),
                    'badges' => [[
                        'tone' => 'warning',
                        'text' => $this->translator->trans('yiggle_hive.shop.wanted.people', [
                            '{count}' => $item['people'],
                        ], 'admin', $adminLocale),
                    ]],
                ];
            }
        }

        return $rows;
    }
}
