<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Check;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shop\Application\Admin\Order\OrderListQueryInterface;
use Yiggle\Hive\Shop\Application\Admin\Order\OrderListView;

/**
 * For a shop that takes no new orders: whether it can be switched off.
 *
 * @internal
 */
final readonly class SellingStoppedCheck implements SetupCheckInterface
{
    private const string LABEL = 'Shop closing';

    private const array WAITING = [OrderListView::ToDo, OrderListView::Ready, OrderListView::Unpaid];

    public function __construct(
        private OrderListQueryInterface $orders,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $waiting = array_sum(array_map(fn (OrderListView $view): int => $this->orders->count($view, '', []), self::WAITING));

        return [$waiting === 0
            ? CheckResult::ok(self::LABEL, 'The shop takes no new orders and none is waiting. Once the withdrawal period of the last one is over, shop.enabled can be false.')
            : CheckResult::warning(self::LABEL, \sprintf('The shop takes no new orders; %d still have to be paid, sent, collected or settled under Sales > Orders. Keep shop.enabled on until then.', $waiting))];
    }
}
