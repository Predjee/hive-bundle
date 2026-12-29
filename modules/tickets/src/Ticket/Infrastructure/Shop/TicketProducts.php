<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Shop;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Ticket\Application\Admin\TicketProductsInterface;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\ProductTickets;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\ProductTicketsRepositoryInterface;

/**
 * @internal
 */
final readonly class TicketProducts implements TicketProductsInterface
{
    public function __construct(
        private ProductDirectoryInterface $products,
        private ProductTicketsRepositoryInterface $tickets,
    ) {
    }

    #[\Override]
    public function skus(Occasion $occasion): array
    {
        $sold = $this->tickets->ofOccasion($occasion);
        $skus = $this->products->skusOf(array_map(static fn (ProductTickets $one): string => $one->getItemId(), $sold));
        $byKind = [];
        foreach ($sold as $one) {
            if (isset($skus[$one->getItemId()])) {
                $byKind[$one->getKind()->getId()][] = $skus[$one->getItemId()];
            }
        }

        return $byKind;
    }

    #[\Override]
    public function sellAs(Kind $kind, array $skus): void
    {
        $items = $this->products->itemsWith($skus);
        $unknown = array_first(array_diff($skus, array_map(strval(...), array_keys($items))));
        if ($unknown !== null) {
            throw OccasionNotChanged::because('no_product', $unknown);
        }
        $this->tickets->sellAs($kind, array_values($items));
    }
}
