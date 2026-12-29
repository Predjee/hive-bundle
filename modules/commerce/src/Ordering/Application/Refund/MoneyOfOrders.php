<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Yiggle\Hive\Ordering\Application\Admin\OrderingActivity;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivityLogInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * @internal
 */
final readonly class MoneyOfOrders implements MoneyOfOrdersInterface
{
    public function __construct(
        private OrderRefunds $refunds,
        private RefundableLines $lines,
        private RefundRepositoryInterface $made,
        private ?OrderingActivityLogInterface $log = null,
    ) {
    }

    #[\Override]
    public function canGoBack(OrderInterface $order): bool
    {
        return $this->refunds->canRefund($order);
    }

    #[\Override]
    public function itemsOf(OrderInterface $order): array
    {
        return array_map(static fn (array $row): RefundableItem => new RefundableItem($row['position'], $row['label'], $row['left'], new Money($row['paidMinor'], $order->getCurrency())), $this->lines->rows($order));
    }

    #[\Override]
    public function worth(OrderInterface $order, array $units): Money
    {
        return $this->refunds->preview($order, $this->lines->selection($order, $units))->amount;
    }

    #[\Override]
    public function sendBack(OrderInterface $order, array $units, string $key): bool
    {
        $attempt = $this->attempt($order, $key);
        $repeated = $this->made($order, $attempt) !== null;
        $refund = $this->refunds->refund($order, $this->lines->selection($order, $units), $attempt);
        if (! $repeated) {
            $this->log?->record(OrderingActivity::refunded($refund));
        }

        return self::isBack($refund);
    }

    #[\Override]
    public function resume(OrderInterface $order, string $key): ?SentBack
    {
        $attempt = $this->attempt($order, $key);
        if ($this->made($order, $attempt) === null) {
            return null;
        }
        $refund = $this->refunds->refund($order, null, $attempt);

        return new SentBack(new Money($refund->getAmountMinor(), $order->getCurrency()), self::isBack($refund));
    }

    /**
     * What the payment provider refused is asked again as another refund, as it answers the same to the same key.
     */
    private function attempt(OrderInterface $order, string $key): string
    {
        $attempt = $key;
        for ($number = 2; $this->made($order, $attempt)?->getStatus() === RefundStatus::Failed; ++$number) {
            $attempt = $key . '-' . $number;
        }

        return $attempt;
    }

    /**
     * @throws RefundNotPossible
     */
    private static function isBack(RefundInterface $refund): bool
    {
        return $refund->getStatus() === RefundStatus::Failed ? throw RefundNotPossible::because(RefundNotPossible::PROVIDER_FAILED) : $refund->getStatus() === RefundStatus::Refunded;
    }

    private function made(OrderInterface $order, string $key): ?RefundInterface
    {
        return array_find($this->made->forOrder($order), static fn (RefundInterface $refund): bool => $refund->getIdempotencyKey() === $key);
    }
}
