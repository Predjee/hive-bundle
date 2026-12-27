<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Round;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Picking\Application\Orders\AllOrders;
use Yiggle\Hive\Picking\Application\Orders\OrderToPick;
use Yiggle\Hive\Picking\Domain\Model\PickGoods;
use Yiggle\Hive\Picking\Domain\Model\PickOrder;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;

/**
 * What there is to pick, and who is picking.
 *
 * @internal
 */
final readonly class WaitingOrders
{
    /**
     * More than fits on a screen; the oldest are first, so the rest follows by itself.
     */
    private const int MOST = 200;

    public function __construct(
        private AllOrders $orders,
        private PickRoundRepositoryInterface $rounds,
        private EditorsInterface $editors,
        #[Autowire(param: 'yiggle_hive.picking.orders_per_round')]
        private int $perRound,
    ) {
    }

    /**
     * @return array{perRound: int, hasSources: bool, silent: list<string>, rounds: list<array<string, mixed>>, waiting: list<array<string, mixed>>}
     */
    public function overview(): array
    {
        $rounds = $this->rounds->open();
        $taken = array_flip(array_merge(...array_map(static fn (PickRound $round): array => array_map(static fn (PickOrder $order): string => $order->getOrderId(), $round->orders()), $rounds)));
        [$all, $silent] = $this->orders->waiting(self::MOST);
        $waiting = array_values(array_filter($all, static fn (OrderToPick $order): bool => ! isset($taken[$order->id])));
        $short = array_flip($this->rounds->cameUpShort(array_map(static fn (OrderToPick $order): string => $order->id, $waiting)));
        $names = $this->editors->namesOf(array_values(array_unique(array_filter(array_map(static fn (PickRound $round): ?int => $round->getPickerId(), $rounds)))));

        return [
            'perRound' => $this->perRound,
            'hasSources' => $this->orders->hasSources(),
            'silent' => $silent,
            'rounds' => array_map(static fn (PickRound $round): array => self::round($round, $names[$round->getPickerId() ?? 0] ?? null), $rounds),
            'waiting' => array_map(static fn (OrderToPick $order): array => [
                'id' => $order->id,
                'reference' => $order->reference,
                'customer' => $order->to->customer,
                'placedAt' => $order->placedAt->format(\DATE_ATOM),
                'method' => $order->to->method,
                'units' => $order->units(),
                'goods' => self::goods($order),
                'short' => isset($short[$order->id]),
            ], $waiting),
        ];
    }

    /**
     * @return list<string> each product once, also when a promotion has it on two lines
     */
    private static function goods(OrderToPick $order): array
    {
        $units = [];
        foreach ($order->goods as $goods) {
            $units[$goods->label] = ($units[$goods->label] ?? 0) + $goods->units;
        }

        return array_map(static fn (int|string $label, int $count): string => $count . ' × ' . $label, array_keys($units), array_values($units));
    }

    /**
     * @return array{id: string, startedAt: string, picker: string|null, orders: int, units: int, picked: int}
     */
    private static function round(PickRound $round, ?string $picker): array
    {
        $goods = array_merge(...array_map(static fn (PickOrder $order): array => $order->goods(), $round->orders()));

        return [
            'id' => $round->getId(),
            'startedAt' => $round->getStartedAt()->format(\DATE_ATOM),
            'picker' => $picker,
            'orders' => \count($round->orders()),
            'units' => array_sum(array_map(static fn (PickGoods $one): int => $one->getUnits(), $goods)),
            'picked' => array_sum(array_map(static fn (PickGoods $one): int => $one->getPicked(), $goods)),
        ];
    }
}
