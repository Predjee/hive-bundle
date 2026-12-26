<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

/**
 * The views of the product workspace, each a count of what it holds; the request names one as `?chip=`.
 *
 * @internal
 */
enum ProductListView: string
{
    case All = 'all';
    case Enabled = 'enabled';
    case Disabled = 'disabled';
    case Draft = 'draft';
    case Incomplete = 'incomplete';
    case Low = 'low';
    case SoldOut = 'sold_out';

    public static function fromQuery(string $chip): self
    {
        return self::tryFrom($chip) ?? self::All;
    }

    public function label(): string
    {
        return 'yiggle_hive.catalog.product.view.' . $this->value;
    }

    public function narrow(ProductListFilter $filter): ProductListFilter
    {
        return match ($this) {
            self::All => $filter,
            self::Enabled => $filter->standing(new ProductStanding(enabled: true)),
            self::Disabled => $filter->standing(new ProductStanding(enabled: false)),
            self::Draft => $filter->standing(new ProductStanding(hasDraft: true)),
            self::Incomplete => $filter->standing(new ProductStanding(complete: false)),
            self::Low => $filter->standing(new ProductStanding(stock: StockStanding::Low)),
            self::SoldOut => $filter->standing(new ProductStanding(stock: StockStanding::SoldOut)),
        };
    }
}
