<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\Fulfilment;

/**
 * @internal
 */
interface FulfilmentRepositoryInterface
{
    public function ofSubmission(string $submissionUuid): ?Fulfilment;

    public function ofOrder(string $orderId): ?Fulfilment;

    /**
     * @param list<string> $submissionUuids
     * @return array<string, Fulfilment> by submission
     */
    public function ofSubmissions(array $submissionUuids): array;

    /**
     * Of orders that may go out now, the oldest first.
     *
     * @param list<string>|null $orderIds only among these
     *
     * @return list<Fulfilment>
     */
    public function goingOut(int $limit, ?array $orderIds = null): array;

    /**
     * With the customer since a moment in this time, and never asked for a review.
     *
     * @return list<Fulfilment>
     */
    public function toReview(\DateTimeImmutable $from, \DateTimeImmutable $until): array;

    /**
     * Under a lock, so an order that two editors send at the same moment goes out once.
     *
     * @template T
     *
     * @param \Closure(): T $do
     *
     * @return T
     */
    public function exclusively(Fulfilment $fulfilment, \Closure $do): mixed;

    /**
     * At once, so what listens to a change finds it stored.
     */
    public function save(Fulfilment $fulfilment): void;
}
