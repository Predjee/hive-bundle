<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Doctrine;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\AdminDigestLogInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\SentMailLogInterface;
use Yiggle\Hive\Notification\Domain\Model\SentDigest;

/**
 * @internal Writes through DBAL so a duplicate does not close the entity manager of a long-running worker.
 */
final readonly class DoctrineAdminDigestLog implements AdminDigestLogInterface
{
    private const string DATE_FORMAT = 'Y-m-d H:i:s';

    private const string DAY_FORMAT = 'Y-m-d';

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[\Override]
    public function claim(string $formUuid, \DateTimeImmutable $at): bool
    {
        try {
            $this->entityManager->getConnection()->insert($this->table(), [
                'form_uuid' => $formUuid,
                'digest_date' => $at->format(self::DAY_FORMAT),
                'claimed_at' => $at->format(self::DATE_FORMAT),
            ]);

            return true;
        } catch (UniqueConstraintViolationException) {
            return $this->takeOverStaleClaim($formUuid, $at);
        }
    }

    #[\Override]
    public function markSent(string $formUuid, \DateTimeImmutable $at): void
    {
        $this->entityManager->getConnection()->update($this->table(), [
            'sent_at' => $at->format(self::DATE_FORMAT),
        ], [
            'form_uuid' => $formUuid,
            'digest_date' => $at->format(self::DAY_FORMAT),
        ]);
    }

    #[\Override]
    public function release(string $formUuid, \DateTimeImmutable $at): void
    {
        $this->entityManager->getConnection()->delete($this->table(), [
            'form_uuid' => $formUuid,
            'digest_date' => $at->format(self::DAY_FORMAT),
            'sent_at' => null,
        ]);
    }

    #[\Override]
    public function lastSentAt(string $formUuid): ?\DateTimeImmutable
    {
        $claimedAt = $this->entityManager->getConnection()->createQueryBuilder()
            ->select('MAX(claimed_at)')
            ->from($this->table())
            ->where('form_uuid = :form')
            ->andWhere('sent_at IS NOT NULL')
            ->setParameter('form', $formUuid)
            ->fetchOne();

        return \is_string($claimedAt) ? new \DateTimeImmutable($claimedAt) : null;
    }

    // One conditional update, so of two workers retrying the same stale claim only one gets an affected row.
    private function takeOverStaleClaim(string $formUuid, \DateTimeImmutable $at): bool
    {
        $staleBefore = $at->modify(\sprintf('-%d minutes', SentMailLogInterface::STALE_CLAIM_MINUTES));

        return $this->entityManager->getConnection()->createQueryBuilder()
            ->update($this->table())
            ->set('claimed_at', ':now')
            ->where('form_uuid = :form')
            ->andWhere('digest_date = :day')
            ->andWhere('sent_at IS NULL')
            ->andWhere('claimed_at < :staleBefore')
            ->setParameter('now', $at->format(self::DATE_FORMAT))
            ->setParameter('form', $formUuid)
            ->setParameter('day', $at->format(self::DAY_FORMAT))
            ->setParameter('staleBefore', $staleBefore->format(self::DATE_FORMAT))
            ->executeStatement() === 1;
    }

    private function table(): string
    {
        return $this->entityManager->getClassMetadata(SentDigest::class)->getTableName();
    }
}
