<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * Sends money of an order back for a part of Hive, or of your project, that knows why: goods that came back, a service that was not given.
 *
 * @api
 */
interface MoneyOfOrdersInterface
{
    /**
     * What an editor needs `view` and `edit` on, for the form of the order.
     */
    public const string SECURITY_CONTEXT = PaymentAdminKeys::SECURITY_CONTEXT;

    /**
     * It is paid, something is left and its payment provider can refund.
     */
    public function canGoBack(OrderInterface $order): bool;

    /**
     * @return list<RefundableItem> in receipt order
     */
    public function itemsOf(OrderInterface $order): array;

    /**
     * What a customer would get. Refunds nothing.
     *
     * @param array<int, int> $units by position
     *
     * @throws RefundNotPossible
     */
    public function worth(OrderInterface $order, array $units): Money;

    /**
     * @param array<int, int> $units by position
     * @param string          $key   the same for the same reason, so it is never paid twice; at most 60 letters, digits and dashes. After the payment provider refused it, the same key tries again
     *
     * @return bool whether the money is back already; false while the payment provider works on it
     *
     * @throws RefundNotPossible
     */
    public function sendBack(OrderInterface $order, array $units, string $key): bool;

    /**
     * What {@see sendBack()} did with this key before, sent again when the payment provider never got it.
     *
     * @return SentBack|null null when nothing went back with it
     *
     * @throws RefundNotPossible
     */
    public function resume(OrderInterface $order, string $key): ?SentBack;
}
