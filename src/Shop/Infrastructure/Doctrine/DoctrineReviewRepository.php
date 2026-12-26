<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Shop\Domain\Model\Review;
use Yiggle\Hive\Shop\Domain\Rating;
use Yiggle\Hive\Shop\Domain\Repository\ReviewRepositoryInterface;
use Yiggle\Hive\Shop\Domain\ReviewState;

/**
 * @internal
 */
final readonly class DoctrineReviewRepository implements ReviewRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function add(Review $review): void
    {
        if (isset($this->ofOrder($review->getSubmissionUuid())[$review->getProductId()])) {
            return;
        }
        $this->em->persist($review);
        $this->em->flush();
    }

    #[\Override]
    public function get(string $id): ?Review
    {
        return $this->em->find(Review::class, $id);
    }

    #[\Override]
    public function remove(Review $review): void
    {
        $this->em->remove($review);
    }

    #[\Override]
    public function ofOrder(string $submissionUuid): array
    {
        $reviews = [];
        foreach ($this->em->getRepository(Review::class)->findBy([
            'submissionUuid' => $submissionUuid,
        ]) as $review) {
            $reviews[$review->getProductId()] = $review;
        }

        return $reviews;
    }

    #[\Override]
    public function shownOf(string $productId, int $limit): array
    {
        return array_values($this->em->getRepository(Review::class)->findBy([
            'productId' => $productId,
            'state' => ReviewState::Shown,
        ], [
            'writtenAt' => 'DESC',
            'id' => 'DESC',
        ], $limit));
    }

    #[\Override]
    public function ratings(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }
        /** @var list<array{productId: string, average: float|string, total: int|string}> $rows */
        $rows = $this->em->createQuery('SELECT review.productId, AVG(review.stars) AS average, COUNT(review.id) AS total FROM ' . Review::class . ' review WHERE review.productId IN (:products) AND review.state = :shown GROUP BY review.productId')
            ->setParameter('products', $productIds)
            ->setParameter('shown', ReviewState::Shown)
            ->getArrayResult();
        $ratings = [];
        foreach ($rows as $row) {
            $ratings[$row['productId']] = new Rating((float) $row['average'], (int) $row['total']);
        }

        return $ratings;
    }

    #[\Override]
    public function latest(int $limit): array
    {
        /** @var list<Review> $reviews */
        $reviews = $this->em->createQuery('SELECT review, CASE WHEN review.state = :waiting THEN 0 ELSE 1 END AS HIDDEN isRead FROM ' . Review::class . ' review ORDER BY isRead ASC, review.writtenAt DESC, review.id DESC')
            ->setParameter('waiting', ReviewState::Waiting)
            ->setMaxResults($limit)
            ->getResult();

        return $reviews;
    }

    #[\Override]
    public function ofAddresses(array $emails): array
    {
        return $emails === [] ? [] : array_values($this->em->getRepository(Review::class)->findBy([
            'author.email' => $emails,
        ], [
            'id' => 'ASC',
        ]));
    }

    #[\Override]
    public function removeOf(array $productIds): void
    {
        if ($productIds !== []) {
            $this->em->createQuery('DELETE FROM ' . Review::class . ' review WHERE review.productId IN (:products)')->setParameter('products', $productIds)->execute();
        }
    }

    #[\Override]
    public function productIds(): array
    {
        /** @var list<string> $ids */
        $ids = $this->em->createQuery('SELECT DISTINCT review.productId FROM ' . Review::class . ' review')->getSingleColumnResult();

        return $ids;
    }

    #[\Override]
    public function flush(): void
    {
        $this->em->flush();
    }
}
