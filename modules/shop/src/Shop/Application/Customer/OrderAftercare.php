<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Application\Download\DownloadLink;
use Yiggle\Hive\Shop\Application\Review\ReviewLink;
use Yiggle\Hive\Shop\Application\Review\Reviews;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalLink;

/**
 * @internal
 */
final readonly class OrderAftercare implements OrderAftercareInterface
{
    /**
     * @param iterable<OrderLinksInterface> $more
     */
    public function __construct(
        private WhatToOrderAgain $again,
        private WithdrawalLink $withdrawal,
        private Reviews $reviews,
        private ReviewLink $review,
        private DownloadLink $downloads,
        #[AutowireIterator(OrderLinksInterface::class)]
        private iterable $more = [],
    ) {
    }

    #[\Override]
    public function orderAgain(OrderInterface $order, string $locale): ?OrderAgain
    {
        return $this->again->of($order, $locale);
    }

    #[\Override]
    public function withdrawalUrl(OrderInterface $order, string $locale): ?string
    {
        return $this->withdrawal->of($order->getSubmission(), $locale);
    }

    #[\Override]
    public function reviewUrl(OrderInterface $order, string $locale): ?string
    {
        return $this->reviews->canWrite($order) ? $this->review->path($order->getSubmission()->getUuid(), $locale) : null;
    }

    #[\Override]
    public function downloadsUrl(OrderInterface $order, string $locale): ?string
    {
        return $this->downloads->of($order, $locale);
    }

    #[\Override]
    public function links(OrderInterface $order, string $locale): array
    {
        return array_merge(...array_map(static fn (OrderLinksInterface $more): array => $more->of($order, $locale), [...$this->more]));
    }
}
