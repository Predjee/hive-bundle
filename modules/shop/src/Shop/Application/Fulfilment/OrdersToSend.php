<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;

/**
 * @internal
 */
final readonly class OrdersToSend implements OrdersToSendInterface
{
    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private Parcels $parcels,
        private FormLocaleInterface $locale,
    ) {
    }

    #[\Override]
    public function waiting(int $limit): array
    {
        return array_values($this->of($this->fulfilments->goingOut($limit)));
    }

    #[\Override]
    public function ofOrders(array $orderIds): array
    {
        return $orderIds === [] ? [] : $this->of($this->fulfilments->goingOut(\count($orderIds), $orderIds));
    }

    /**
     * @param list<Fulfilment> $fulfilments
     *
     * @return array<string, OrderToSend>
     */
    private function of(array $fulfilments): array
    {
        $left = $this->parcels->leftOf(array_map(static fn (Fulfilment $fulfilment): OrderInterface => $fulfilment->getOrder(), $fulfilments));
        $orders = [];
        foreach ($fulfilments as $fulfilment) {
            $order = $fulfilment->getOrder();
            $goods = array_map(self::goods(...), $left[$order->getId()] ?? []);
            if ($goods !== []) {
                $orders[$order->getId()] = new OrderToSend($order, $fulfilment->getWay(), $fulfilment->getMethod(), $this->locale->of($order->getSubmission()->getForm()), $goods);
            }
        }

        return $orders;
    }

    private static function goods(GoodsLeft $left): LineToSend
    {
        $line = $left->line;

        return new LineToSend(
            $left->id(),
            $left->itemId(),
            $left->units,
            $line->getLabel(),
            $line->getArticleNumber(),
            $line->getCustomerText(),
        );
    }
}
