<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Order;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Ordering\Application\Handover\OrderOutbox;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Repository\OrderStoreInterface;
use Yiggle\Hive\Submission\Application\Receipt\StoredReceiptsInterface;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * With the customer tax profile its VAT was decided on and the billing details its invoice is made out to. Forms
 * without prices place no order.
 *
 * @internal
 */
final readonly class OrderBook implements StoredReceiptsInterface
{
    public function __construct(
        private OrderStoreInterface $orders,
        private OrdersOfSubmissionsInterface $ordersOfSubmissions,
        private OrderBuyerReader $buyers,
        private OrderOutbox $outbox,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    #[\Override]
    public function store(SubmissionInterface $submission, ReceiptInterface $receipt): void
    {
        if ($receipt->isEmpty()) {
            return;
        }

        $lines = OrderLineFactory::fromReceipt($receipt);
        if ($lines === []) {
            return;
        }
        $buyer = $this->buyers->read($submission);
        $order = new Order(Submission::of($submission), $receipt->getCurrency(), $lines, $this->clock->now(), $buyer);
        if ($order->getTotal()->minor !== $receipt->getTotalMinor()) {
            throw new \LogicException(\sprintf('The order lines add up to %d, the receipt to %d.', $order->getTotal()->minor, $receipt->getTotalMinor()));
        }

        $this->orders->add($order);
        $this->outbox->note($order);
    }

    #[\Override]
    public function find(SubmissionInterface $submission): ?ReceiptInterface
    {
        $order = $this->orders->findBySubmission($submission);

        return $order === null ? null : OrderReceipt::of($order);
    }

    #[\Override]
    public function findAll(array $submissions): array
    {
        $orders = $this->ordersOfSubmissions->ordersOf(array_map(
            static fn (SubmissionInterface $submission): string => $submission->getUuid(),
            $submissions,
        ));

        return array_map(OrderReceipt::of(...), $orders);
    }

    #[\Override]
    public function countForForm(string $formUuid): int
    {
        return $this->orders->countByForm($formUuid);
    }
}
