<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce\Picking;

use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Yiggle\Hive\Picking\Application\Orders\OrdersOutOfReach;
use Yiggle\Hive\Picking\Application\Orders\OrdersToPickInterface;
use Yiggle\Hive\Picking\Application\Orders\OrderToPick;
use Yiggle\Hive\Picking\Application\Orders\PackedBox;
use Yiggle\HiveWooCommerce\Client\WooCommerceClient;
use Yiggle\HiveWooCommerce\Client\WooCommerceRefusal;
use Yiggle\HiveWooCommerce\WooCommerce;

/**
 * Orders customers placed in WooCommerce, picked and packed in Hive. A packed order is *Completed* there, which mails the
 * customer.
 *
 * @internal
 */
final readonly class WooCommerceOrdersToPick implements OrdersToPickInterface
{
    /**
     * Every tick on the list asks for the orders of the round again.
     */
    private const int SECONDS = 30;

    private const int PER_PAGE = 100;

    public function __construct(
        private WooCommerceClient $shop,
        private ReadOrder $read,
        private CacheInterface $cache,
    ) {
    }

    #[\Override]
    public function key(): string
    {
        return 'woocommerce';
    }

    #[\Override]
    public function waiting(int $limit): array
    {
        return array_values($this->ask([
            'per_page' => min($limit, self::PER_PAGE),
        ]));
    }

    #[\Override]
    public function ofOrders(array $orderIds): array
    {
        sort($orderIds);

        return $this->cache->get(self::cacheKey($orderIds), function (ItemInterface $item) use ($orderIds): array {
            $item->expiresAfter(self::SECONDS);

            return $this->ask([
                'per_page' => self::PER_PAGE,
                'include' => implode(',', $orderIds),
            ]);
        });
    }

    #[\Override]
    public function send(string $orderId, PackedBox $box): void
    {
        $box->isComplete || throw new \DomainException('WooCommerce sends an order in one go. Put it back until everything is there.');
        try {
            if ($box->trackingUrl !== null) {
                $this->shop->post('orders/' . $orderId . '/notes', [
                    'note' => $box->trackingUrl,
                    'customer_note' => $box->tellCustomer,
                ]);
            }
            $this->shop->put('orders/' . $orderId, [
                'status' => 'completed',
            ]);
        } catch (WooCommerceRefusal $refusal) {
            throw new \DomainException($refusal->getMessage(), previous: $refusal);
        } catch (ExceptionInterface $exception) {
            throw new OrdersOutOfReach(WooCommerce::NAME, $exception);
        }
    }

    /**
     * Paid and not sent yet is *Processing* there.
     *
     * @param array<string, string|int> $query
     *
     * @return array<int|string, OrderToPick>
     *
     * @throws OrdersOutOfReach
     */
    private function ask(array $query): array
    {
        $orders = [];
        try {
            /** @var list<array<string, mixed>> $rows */
            $rows = $this->shop->get('orders', $query + [
                'status' => 'processing',
                'orderby' => 'date',
                'order' => 'asc',
            ]);
            foreach ($rows as $row) {
                $order = $this->read->order($row);
                if ($order !== null) {
                    $orders[$order->id] = $order;
                }
            }
        } catch (WooCommerceRefusal|ExceptionInterface $exception) {
            throw new OrdersOutOfReach(WooCommerce::NAME, $exception);
        }

        return $orders;
    }

    /**
     * @param list<string> $orderIds
     */
    private static function cacheKey(array $orderIds): string
    {
        return 'hive_woocommerce.picking.' . hash('xxh128', implode(',', $orderIds));
    }
}
