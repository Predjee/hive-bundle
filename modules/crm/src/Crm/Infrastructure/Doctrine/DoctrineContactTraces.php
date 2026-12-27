<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Crm\Domain\Model\ContactLink;
use Yiggle\Hive\Crm\Domain\Model\ContactMerge;
use Yiggle\Hive\Crm\Domain\Model\ContactNote;
use Yiggle\Hive\Crm\Domain\Model\MadeContact;
use Yiggle\Hive\Crm\Domain\Model\MailConsent;
use Yiggle\Hive\Crm\Domain\Repository\ContactTracesInterface;

/**
 * @internal
 */
final readonly class DoctrineContactTraces implements ContactTracesInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function rememberMade(string $contactId, \DateTimeImmutable $at): void
    {
        $this->em->persist(new MadeContact($contactId, $at));
        $this->em->flush();
    }

    #[\Override]
    public function leftOver(\DateTimeImmutable $madeBefore): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('made.contactId')
            ->from(MadeContact::class, 'made')
            ->andWhere('made.madeAt < :before')
            ->andWhere('NOT EXISTS (SELECT 1 FROM ' . ContactLink::class . ' link WHERE link.contactId = made.contactId)')
            ->andWhere('NOT EXISTS (SELECT 1 FROM ' . ContactMerge::class . ' merge WHERE merge.contactId = made.contactId OR merge.intoId = made.contactId)')
            ->andWhere('NOT EXISTS (SELECT 1 FROM ' . MailConsent::class . ' consent WHERE consent.contactId = made.contactId AND consent.withdrawnAt IS NULL)')
            ->andWhere('NOT EXISTS (SELECT 1 FROM ' . ContactNote::class . ' note WHERE note.contactId = made.contactId)')
            ->setParameter('before', $madeBefore)
            ->orderBy('made.contactId', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'contactId');
    }

    #[\Override]
    public function erase(array $contactIds): void
    {
        foreach ([ContactLink::class, ContactMerge::class, MadeContact::class, MailConsent::class, ContactNote::class] as $kind) {
            $kept = $this->em->getRepository($kind)->findBy([
                'contactId' => $contactIds,
            ]);
            array_walk($kept, $this->em->remove(...));
        }
        $this->em->flush();
    }
}
