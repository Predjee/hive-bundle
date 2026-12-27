<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * Nothing is sent for an order that was cancelled or paid back in the meantime.
 *
 * @internal
 */
final readonly class OrderHandling implements OrderHandlingInterface
{
    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private SubmissionRepositoryInterface $submissions,
        private OrderRepositoryInterface $orders,
        private ClockInterface $clock,
        private Parcels $parcels,
        private GoodsNews $news,
    ) {
    }

    #[\Override]
    public function move(string $orderId, FulfilmentState $state, ?string $trackingUrl = null, bool $tellCustomer = true): bool
    {
        $fulfilment = $this->fulfilments->ofOrder($orderId) ?? throw FulfilmentNotPossible::alreadyMoved();
        if ($fulfilment->getState() === $state) {
            return false;
        }
        $this->moveSubmission($fulfilment->getSubmissionUuid(), $state, $trackingUrl, $tellCustomer);

        return true;
    }

    #[\Override]
    public function sendPart(string $orderId, array $units, ?string $trackingUrl = null, bool $tellCustomer = true): void
    {
        $submissionUuid = ($this->fulfilments->ofOrder($orderId) ?? throw FulfilmentNotPossible::alreadyMoved())->getSubmissionUuid();
        $this->exclusively($submissionUuid, function () use ($submissionUuid, $units, $trackingUrl, $tellCustomer): void {
            [, $order] = $this->goodsOf($submissionUuid, FulfilmentState::Sent);
            $this->sendParcel($submissionUuid, $this->parcels->perLine($order, $units), true, $trackingUrl, $tellCustomer);
        });
    }

    #[\Override]
    public function sendGoods(string $orderId, array $units, bool $restFollows = true, ?string $trackingUrl = null, bool $tellCustomer = true): void
    {
        $fulfilment = $this->fulfilments->ofOrder($orderId) ?? throw FulfilmentNotPossible::alreadyMoved();
        $this->sendParcel($fulfilment->getSubmissionUuid(), $units, $restFollows, $trackingUrl, $tellCustomer);
    }

    /**
     * @throws FulfilmentNotPossible
     */
    public function assertMaySend(string $submissionUuid): void
    {
        $this->goodsOf($submissionUuid, FulfilmentState::Sent);
    }

    /**
     * @throws FulfilmentNotPossible
     */
    public function moveSubmission(string $submissionUuid, FulfilmentState $state, ?string $trackingUrl, bool $tellCustomer): void
    {
        $this->exclusively($submissionUuid, fn () => $this->moveGoods($submissionUuid, $state, $trackingUrl, $tellCustomer));
    }

    /**
     * @param array<int, int> $units       by the id of the line
     * @param bool            $restFollows false when what is left is not sent any more, which finishes the order
     *
     * @throws FulfilmentNotPossible
     */
    public function sendParcel(string $submissionUuid, array $units, bool $restFollows, ?string $trackingUrl, bool $tellCustomer): void
    {
        $this->exclusively($submissionUuid, fn () => $this->packAndSend($submissionUuid, $units, $restFollows, $trackingUrl, $tellCustomer));
    }

    /**
     * @throws FulfilmentNotPossible
     */
    private function moveGoods(string $submissionUuid, FulfilmentState $state, ?string $trackingUrl, bool $tellCustomer): void
    {
        [$fulfilment, $order] = $this->goodsOf($submissionUuid, $state);
        if ($state === FulfilmentState::Open && $this->parcels->takeBackLast($order) && $fulfilment->getState() === $state) {
            return;
        }
        $now = $this->clock->now();
        $wasPickedUp = $fulfilment->getState() === FulfilmentState::PickedUp;
        $fulfilment->moveTo($state, $now, $trackingUrl);
        if ($wasPickedUp || $state === FulfilmentState::PickedUp) {
            $this->parcels->handedOver($order, $wasPickedUp);
        }
        if ($state === FulfilmentState::Sent && $this->parcels->left($order) !== []) {
            $this->parcels->pack($order, null, $now, $trackingUrl);
        }
        $this->fulfilments->save($fulfilment);
        $this->news->moved($order, $fulfilment, $now, $tellCustomer);
    }

    /**
     * @param array<int, int> $units
     *
     * @throws FulfilmentNotPossible
     */
    private function packAndSend(string $submissionUuid, array $units, bool $restFollows, ?string $trackingUrl, bool $tellCustomer): void
    {
        [$fulfilment, $order] = $this->goodsOf($submissionUuid, FulfilmentState::Sent);
        $now = $this->clock->now();
        $this->parcels->pack($order, $units, $now, Fulfilment::checkedLink($trackingUrl));
        if ($restFollows && $this->parcels->left($order) !== []) {
            $this->news->partSent($order, $now, $trackingUrl, $tellCustomer);

            return;
        }
        $fulfilment->moveTo(FulfilmentState::Sent, $now, $trackingUrl);
        $this->fulfilments->save($fulfilment);
        $this->news->moved($order, $fulfilment, $now, $tellCustomer);
    }

    /**
     * @param \Closure(): void $do
     *
     * @throws FulfilmentNotPossible
     */
    private function exclusively(string $submissionUuid, \Closure $do): void
    {
        $this->fulfilments->exclusively($this->fulfilments->ofSubmission($submissionUuid) ?? throw FulfilmentNotPossible::alreadyMoved(), $do);
    }

    /**
     * @return array{Fulfilment, OrderInterface}
     *
     * @throws FulfilmentNotPossible
     */
    private function goodsOf(string $submissionUuid, FulfilmentState $state): array
    {
        $fulfilment = $this->fulfilments->ofSubmission($submissionUuid);
        $submission = $this->submissions->findByUuid($submissionUuid);
        $order = $submission === null ? null : $this->orders->findBySubmission($submission);
        if ($fulfilment === null || $order === null || ! ($fulfilment->mayMoveTo($state) || ($state === FulfilmentState::Open && $this->parcels->of($order) !== []))) {
            throw FulfilmentNotPossible::alreadyMoved();
        }
        if ($state !== FulfilmentState::Open && OrderProgress::hasEnded($order)) {
            throw FulfilmentNotPossible::orderEnded();
        }

        return [$fulfilment, $order];
    }
}
