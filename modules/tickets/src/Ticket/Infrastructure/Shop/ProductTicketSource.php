<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Shop;

use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Application\Entries\CountedEntriesInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Application\Plan\TicketSourceInterface;
use Yiggle\Hive\Ticket\Domain\PlannedTicket;
use Yiggle\Hive\Ticket\Domain\Repository\ProductTicketsRepositoryInterface;

/**
 * One ticket for every unit of a product that is one, from the cart of the shop.
 *
 * @internal
 */
final readonly class ProductTicketSource implements TicketSourceInterface
{
    /**
     * How an order line of the shop names its item.
     */
    private const string SHOP = 'shop:';

    public function __construct(
        private OrderRepositoryInterface $orders,
        private ProductTicketsRepositoryInterface $products,
        private CountedEntriesInterface $entries,
    ) {
    }

    #[\Override]
    public function planned(SubmissionInterface $submission): array
    {
        $lines = array_filter($this->orders->findBySubmission($submission)?->getLines() ?? [], static fn (OrderLineInterface $line): bool => str_starts_with((string) $line->getItemReference(), self::SHOP));
        $kinds = $this->products->kindsOf(array_values(array_map(self::itemOf(...), $lines)));
        $buyer = $kinds === [] ? null : ($this->entries->of($submission, null)[0] ?? null)?->name;
        $planned = [];
        foreach ($lines as $line) {
            $kind = $kinds[self::itemOf($line)] ?? null;
            if ($kind !== null && $line->getQuantity() > 0) {
                $planned = [...$planned, ...array_fill(0, $line->getQuantity(), new PlannedTicket($kind->getOccasion(), [$kind], $buyer, $kind->getName()))];
            }
        }

        return $planned;
    }

    private static function itemOf(OrderLineInterface $line): string
    {
        return substr((string) $line->getItemReference(), \strlen(self::SHOP));
    }
}
