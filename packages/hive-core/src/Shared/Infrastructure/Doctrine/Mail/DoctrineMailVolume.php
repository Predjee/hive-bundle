<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Doctrine\Mail;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Yiggle\Hive\Shared\Application\Mail\MailVolumeInterface;
use Yiggle\Hive\Shared\Domain\Mail\OutgoingMail;

/**
 * @internal Writes through DBAL, so recording a mail never flushes what the caller has pending.
 */
final readonly class DoctrineMailVolume implements MailVolumeInterface
{
    private const string DATE_FORMAT = 'Y-m-d H:i:s';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    #[\Override]
    public function record(int $recipients): void
    {
        $now = $this->clock->now();
        $connection = $this->entityManager->getConnection();
        $connection->createQueryBuilder()
            ->delete($this->table())
            ->where('sent_at < :dayAgo')
            ->setParameter('dayAgo', $this->dayBefore($now))
            ->executeStatement();
        $connection->insert($this->table(), [
            'sent_at' => $now->format(self::DATE_FORMAT),
            'recipients' => $recipients,
        ]);
    }

    #[\Override]
    public function lastDay(): int
    {
        $sum = $this->entityManager->getConnection()->createQueryBuilder()
            ->select('COALESCE(SUM(recipients), 0)')
            ->from($this->table())
            ->where('sent_at >= :dayAgo')
            ->setParameter('dayAgo', $this->dayBefore($this->clock->now()))
            ->executeQuery()
            ->fetchOne();

        return (int) $sum;
    }

    private function dayBefore(\DateTimeImmutable $now): string
    {
        return $now->modify('-1 day')->format(self::DATE_FORMAT);
    }

    private function table(): string
    {
        return $this->entityManager->getClassMetadata(OutgoingMail::class)->getTableName();
    }
}
