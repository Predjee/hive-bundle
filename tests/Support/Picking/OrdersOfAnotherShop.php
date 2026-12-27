<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Picking;

use Yiggle\Hive\Picking\Application\Orders\Clues;
use Yiggle\Hive\Picking\Application\Orders\Destination;
use Yiggle\Hive\Picking\Application\Orders\GoodsToPick;
use Yiggle\Hive\Picking\Application\Orders\OrdersOutOfReach;
use Yiggle\Hive\Picking\Application\Orders\OrdersToPickInterface;
use Yiggle\Hive\Picking\Application\Orders\OrderToPick;
use Yiggle\Hive\Picking\Application\Orders\PackedBox;

final class OrdersOfAnotherShop implements OrdersToPickInterface
{
    public bool $answers = true;

    /**
     * @var array<int|string, PackedBox>
     */
    public array $sent = [];

    #[\Override]
    public function key(): string
    {
        return 'elsewhere';
    }

    #[\Override]
    public function waiting(int $limit): array
    {
        return \array_slice(array_values($this->orders()), 0, $limit);
    }

    #[\Override]
    public function ofOrders(array $orderIds): array
    {
        return array_intersect_key($this->orders(), array_flip($orderIds));
    }

    #[\Override]
    public function send(string $orderId, PackedBox $box): void
    {
        $box->isComplete || throw new \DomainException('The other shop sends an order in one go.');
        $this->sent[$orderId] = $box;
    }

    /**
     * One with a shirt our catalogue has under the same number, and one with something it does not know.
     *
     * @return array<int|string, OrderToPick>
     */
    private function orders(): array
    {
        $this->answers || throw new OrdersOutOfReach('The other shop');
        $orders = [];
        foreach ([
            '7' => new GoodsToPick('71', 'Shirt of theirs', 2, new Clues(articleNumber: 'TS-0')),
            '8' => new GoodsToPick('81', 'Mug', 3, new Clues(articleNumber: 'MUG', barcode: '871', picture: 'https://elsewhere.test/mug.jpg', place: 'C-09'), 'For Ann'),
        ] as $id => $goods) {
            $orders[(string) $id] = new OrderToPick((string) $id, 'WEB-' . $id, new \DateTimeImmutable('2020-01-0' . $id), [$goods], new Destination('Ann', ['Ann', 'Main Street 1', 'London'], 'Post'), 'en');
        }

        return array_diff_key($orders, $this->sent);
    }
}
