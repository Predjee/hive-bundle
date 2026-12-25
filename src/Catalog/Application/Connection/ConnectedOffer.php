<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Connection;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * What one item costs in another shop, and where to order it.
 *
 * @api
 */
final readonly class ConnectedOffer
{
    /**
     * @param string     $url    a web address, or a path on this site
     * @param Money|null $before the lowest price of the thirty days before a reduction
     */
    public function __construct(
        public Money $price,
        public string $url,
        public ?Money $before = null,
    ) {
        if (preg_match('#^(?:https?://|/(?!/))#i', $url) !== 1) {
            throw new \InvalidArgumentException(\sprintf('"%s" is no address to order at.', $url));
        }
    }
}
