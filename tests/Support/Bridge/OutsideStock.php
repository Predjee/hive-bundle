<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Bridge;

use Yiggle\Hive\Catalog\Application\Connection\ConnectedStockInterface;
use Yiggle\Hive\Catalog\Domain\Model\NotEnoughStock;

/**
 * An ERP or till outside the site that counts some of the items.
 */
final class OutsideStock implements ConnectedStockInterface
{
    /**
     * @var array<string, int> units by article number
     */
    public array $units = [];

    public bool $down = false;

    #[\Override]
    public function countsOf(array $skus): array
    {
        return $this->down ? throw new \RuntimeException('No answer.') : array_intersect_key($this->units, array_flip($skus));
    }

    #[\Override]
    public function take(string $sku, int $quantity): void
    {
        if ($this->units[$sku] < $quantity) {
            throw NotEnoughStock::of($sku, $quantity);
        }
        $this->units[$sku] -= $quantity;
    }

    #[\Override]
    public function putBack(string $sku, int $quantity): void
    {
        $this->units[$sku] += $quantity;
    }
}
