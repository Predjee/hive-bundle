<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Orders;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * The orders of every source together. An order is known by its source and its id there, as two shops can count alike.
 *
 * @internal
 */
final readonly class AllOrders
{
    private const string BETWEEN = ':';

    /**
     * @param iterable<OrdersToPickInterface> $sources
     */
    public function __construct(
        #[AutowireIterator(OrdersToPickInterface::class)]
        private iterable $sources,
    ) {
    }

    public static function idIn(string $source, string $orderId): string
    {
        return $source . self::BETWEEN . $orderId;
    }

    public function hasSources(): bool
    {
        return array_any([...$this->sources], static fn (): bool => true);
    }

    /**
     * @return array{list<OrderToPick>, list<string>} the oldest first, and the names of sources that give no answer
     */
    public function waiting(int $limit): array
    {
        $waiting = [];
        $silent = [];
        foreach ($this->sources as $source) {
            try {
                $waiting = [...$waiting, ...array_map(static fn (OrderToPick $order): OrderToPick => $order->known(self::idIn($source->key(), $order->id)), $source->waiting($limit))];
            } catch (OrdersOutOfReach $exception) {
                $silent[] = $exception->name;
            }
        }
        usort($waiting, static fn (OrderToPick $a, OrderToPick $b): int => $a->placedAt <=> $b->placedAt);

        return [\array_slice($waiting, 0, $limit), $silent];
    }

    /**
     * @param list<string> $orderIds
     *
     * @return array<string, OrderToPick>
     *
     * @throws OrdersOutOfReach
     */
    public function ofOrders(array $orderIds): array
    {
        $found = [];
        foreach ($this->sources as $source) {
            $own = $this->ownIds($source, $orderIds);
            foreach ($own === [] ? [] : $source->ofOrders(array_values($own)) as $order) {
                $id = self::idIn($source->key(), $order->id);
                $found[$id] = $order->known($id);
            }
        }

        return $found;
    }

    /**
     * @throws \DomainException
     */
    public function send(string $orderId, PackedBox $box): void
    {
        foreach ($this->sources as $source) {
            foreach ($this->ownIds($source, [$orderId]) as $own) {
                $source->send($own, $box);
            }
        }
    }

    /**
     * @param array<string, array<string, int>|null> $boxes by order, see {@see PrintsForBoxesInterface::packingSlips()}
     *
     * @return array{list<string>, list<string>} pages of the sources that have their own, and the orders without
     */
    public function packingSlips(array $boxes): array
    {
        $pages = [];
        $without = array_keys($boxes);
        foreach ($this->sources as $source) {
            $own = $this->ownIds($source, array_keys($boxes));
            $page = $source instanceof PrintsForBoxesInterface && $own !== [] ? $source->packingSlips(array_combine($own, array_intersect_key($boxes, $own))) : null;
            if ($page !== null) {
                $pages[] = $page;
                $without = array_values(array_diff($without, array_keys($own)));
            }
        }

        return [$pages, $without];
    }

    public function label(string $orderId): ?BoxLabel
    {
        foreach ($this->sources as $source) {
            if ($source instanceof PrintsForBoxesInterface && $this->ownIds($source, [$orderId]) !== []) {
                return $source->label($this->ownIds($source, [$orderId])[$orderId]);
            }
        }

        return null;
    }

    /**
     * @param list<string> $orderIds
     *
     * @return array<string, string> the ids as the source knows them, by ours
     */
    private function ownIds(OrdersToPickInterface $source, array $orderIds): array
    {
        $prefix = $source->key() . self::BETWEEN;
        $own = [];
        foreach ($orderIds as $id) {
            if (str_starts_with($id, $prefix)) {
                $own[$id] = substr($id, \strlen($prefix));
            }
        }

        return $own;
    }
}
