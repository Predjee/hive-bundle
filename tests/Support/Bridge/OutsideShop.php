<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Bridge;

use Yiggle\Hive\Catalog\Application\Connection\ConnectedOffer;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedShopInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * A shop outside the site, by article number. It gives offers and the bundle does the rest; like a bridge in a package of its
 * own, it uses public types only.
 */
final class OutsideShop implements ConnectedShopInterface
{
    /**
     * @var array<string, int> cents by article number
     */
    public array $prices = [];

    public bool $down = false;

    #[\Override]
    public function offers(array $products): array
    {
        if ($this->down) {
            throw new \RuntimeException('No answer.');
        }
        $offers = [];
        foreach ($products as $product) {
            foreach ($product->items() as $item) {
                $cents = $this->prices[(string) $item->sku()] ?? null;
                if ($cents !== null) {
                    $offers[$item->itemId()] = new ConnectedOffer(new Money($cents, 'EUR'), 'https://shop.example.test/' . strtolower((string) $item->sku()));
                }
            }
        }

        return $offers;
    }
}
