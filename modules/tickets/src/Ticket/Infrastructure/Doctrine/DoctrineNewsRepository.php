<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Doctrine;

use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\RowLock;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\News;
use Yiggle\Hive\Ticket\Domain\Model\NewsReceiver;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\MoneyBack;
use Yiggle\Hive\Ticket\Domain\Reach;
use Yiggle\Hive\Ticket\Domain\Repository\NewsRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;
use Yiggle\Hive\Ticket\Domain\ToldState;

/**
 * @internal
 */
final readonly class DoctrineNewsRepository implements NewsRepositoryInterface
{
    private const int PART = 500;

    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function find(string $id): ?News
    {
        return $this->em->find(News::class, $id);
    }

    #[\Override]
    public function ofOccasion(Occasion $occasion): array
    {
        return $this->em->getRepository(News::class)->findBy([
            'occasion' => $occasion,
        ], [
            'writtenAt' => 'DESC',
            'id' => 'DESC',
        ]);
    }

    #[\Override]
    public function reach(Occasion $occasion, ?Kind $kind, ?TimeSlot $slot): Reach
    {
        /** @var array{registrations: int|string, known: int|string, tickets: int|string, worth: int|string|null} $row */
        $row = $this->audience($occasion, $kind, $slot)
            ->select('COUNT(DISTINCT ticket.submission) AS registrations', 'COUNT(ticket.submission) AS known', 'COUNT(ticket.id) AS tickets', 'SUM(CASE WHEN ticket.submission IS NULL THEN 0 ELSE ticket.worthMinor END) AS worth')
            ->getQuery()
            ->getSingleResult();

        return new Reach((int) $row['registrations'], (int) $row['tickets'], (int) $row['tickets'] - (int) $row['known'], (int) $row['worth']);
    }

    #[\Override]
    public function add(News $news): void
    {
        $this->em->wrapInTransaction(function () use ($news): void {
            $this->em->persist($news);
            $this->em->flush();
            // First, as it finds tickets that were made a moment ago too; then it is for whoever has one of them.
            $news->callsOff() ? $this->cancel($news) : null;
            /** @var list<string> $registrations */
            $registrations = ($news->callsOff() ? $this->calledOffBy($news) : $this->audience($news->getOccasion(), $news->getKind(), $news->getSlot()))
                ->select('DISTINCT IDENTITY(ticket.submission)')
                ->andWhere('ticket.submission IS NOT NULL')
                ->getQuery()
                ->getSingleColumnResult();
            foreach (array_chunk($registrations, self::PART) as $some) {
                $receivers = array_map(fn (string $uuid): NewsReceiver => new NewsReceiver($news, $this->em->getReference(SubmissionInterface::class, $uuid) ?? throw new \LogicException('A reference is never null.')), $some);
                array_map($this->em->persist(...), $receivers);
                $this->em->flush();
                array_map($this->em->detach(...), $receivers);
            }
        });
    }

    #[\Override]
    public function thatCalledOff(Ticket $ticket): ?News
    {
        // Locked, as that reads what is stored now: this transaction may have begun before it was called off.
        $all = $this->em->wrapInTransaction(fn (): array => $this->em->createQueryBuilder()
            ->select('news')
            ->from(News::class, 'news')
            ->where('news.occasion = :occasion')
            ->orderBy('news.writtenAt', 'DESC')
            ->addOrderBy('news.id', 'DESC')
            ->setParameter('occasion', $ticket->getOccasion())
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_READ)
            ->getResult());

        return array_find($all, static fn (News $news): bool => $news->callsOff() && ($news->getSlot() === null || $news->getSlot() === $ticket->getSlot()));
    }

    #[\Override]
    public function include(Ticket $ticket, ?News $news, \DateTimeImmutable $now): void
    {
        $ticket->moveTo(TicketState::Cancelled, $now, $news);
        $submission = $ticket->getSubmission();
        if ($news !== null && $submission !== null && $this->receiver($news->getId(), $submission->getUuid()) === null) {
            $this->em->persist(new NewsReceiver($news, $submission));
        }
        $this->em->flush();
    }

    #[\Override]
    public function waiting(News $news): array
    {
        /** @var list<string> */
        return $this->em->createQuery('SELECT IDENTITY(receiver.submission) FROM ' . NewsReceiver::class . ' receiver WHERE receiver.news = :news AND (receiver.told = :waiting OR receiver.money = :failed) ORDER BY receiver.id')
            ->setParameter('news', $news)
            ->setParameter('waiting', ToldState::Waiting)
            ->setParameter('failed', MoneyBack::Failed)
            ->getSingleColumnResult();
    }

    #[\Override]
    public function receiver(string $newsId, string $submissionUuid): ?NewsReceiver
    {
        return $this->em->getRepository(NewsReceiver::class)->findOneBy([
            'news' => $newsId,
            'submission' => $submissionUuid,
        ]);
    }

    #[\Override]
    public function receiverById(string $id): ?NewsReceiver
    {
        return $this->em->find(NewsReceiver::class, $id);
    }

    #[\Override]
    public function change(NewsReceiver $receiver, \Closure $do): void
    {
        RowLock::change($this->em, $receiver, $do);
    }

    #[\Override]
    public function counts(News $news): array
    {
        /** @var list<array{told: ToldState, money: MoneyBack|null, registrations: int|string, minor: int|string}> $rows */
        $rows = $this->em->createQuery('SELECT receiver.told, receiver.money, COUNT(receiver.id) AS registrations, SUM(receiver.amountMinor) AS minor FROM ' . NewsReceiver::class . ' receiver WHERE receiver.news = :news GROUP BY receiver.told, receiver.money')
            ->setParameter('news', $news)
            ->getResult();
        $counts = [
            'told' => array_fill_keys(array_column(ToldState::cases(), 'value'), 0),
            'money' => array_fill_keys(array_column(MoneyBack::cases(), 'value'), [
                'registrations' => 0,
                'minor' => 0,
            ]),
        ];
        foreach ($rows as $row) {
            $counts['told'][$row['told']->value] += (int) $row['registrations'];
            if ($row['money'] !== null) {
                $counts['money'][$row['money']->value]['registrations'] += (int) $row['registrations'];
                $counts['money'][$row['money']->value]['minor'] += (int) $row['minor'];
            }
        }

        return $counts;
    }

    #[\Override]
    public function toDo(News $news, int $most): array
    {
        /** @var list<NewsReceiver> */
        return $this->em->createQueryBuilder()
            ->select('receiver', 'submission')
            ->from(NewsReceiver::class, 'receiver')
            ->join('receiver.submission', 'submission')
            ->where('receiver.news = :news')
            ->andWhere('receiver.told = :unknown OR receiver.money IN (:money)')
            ->orderBy('receiver.id')
            ->setMaxResults($most)
            ->setParameter('news', $news)
            ->setParameter('unknown', ToldState::NoAddress)
            ->setParameter('money', [MoneyBack::Failed, MoneyBack::ByHand])
            ->getQuery()
            ->getResult();
    }

    private function cancel(News $news): void
    {
        $query = $this->em->createQueryBuilder()
            ->update(Ticket::class, 'ticket')
            ->set('ticket.state', ':cancelled')
            ->set('ticket.changedAt', ':now')
            ->set('ticket.calledOffBy', ':news')
            ->where('ticket.occasion = :occasion')
            ->andWhere('ticket.state <> :cancelled')
            ->setParameter('cancelled', TicketState::Cancelled)
            ->setParameter('now', $news->getWrittenAt(), Types::DATETIME_IMMUTABLE)
            ->setParameter('news', $news)
            ->setParameter('occasion', $news->getOccasion());
        if ($news->getSlot() !== null) {
            $query->andWhere('ticket.slot = :slot')->setParameter('slot', $news->getSlot());
        }
        $query->getQuery()->execute();
    }

    private function calledOffBy(News $news): QueryBuilder
    {
        return $this->em->createQueryBuilder()
            ->from(Ticket::class, 'ticket')
            ->where('ticket.calledOffBy = :news')
            ->setParameter('news', $news);
    }

    private function audience(Occasion $occasion, ?Kind $kind, ?TimeSlot $slot): QueryBuilder
    {
        $query = $this->em->createQueryBuilder()
            ->from(Ticket::class, 'ticket')
            ->where('ticket.occasion = :occasion')
            ->andWhere('ticket.state <> :cancelled')
            ->setParameter('occasion', $occasion)
            ->setParameter('cancelled', TicketState::Cancelled);
        if ($kind !== null) {
            $query->andWhere(':kind MEMBER OF ticket.kinds')->setParameter('kind', $kind);
        }
        if ($slot !== null) {
            $query->andWhere('ticket.slot = :slot OR :slot MEMBER OF ticket.partSlots')->setParameter('slot', $slot);
        }

        return $query;
    }
}
