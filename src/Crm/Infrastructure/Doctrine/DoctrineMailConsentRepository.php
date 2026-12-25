<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Crm\Domain\Model\MailConsent;
use Yiggle\Hive\Crm\Domain\Repository\MailConsentRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineMailConsentRepository implements MailConsentRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function find(string $id): ?MailConsent
    {
        return $this->em->find(MailConsent::class, $id);
    }

    #[\Override]
    public function ofContacts(?array $contactIds): array
    {
        $consents = $this->em->getRepository(MailConsent::class)->findBy($contactIds === null ? [] : [
            'contactId' => $contactIds,
        ]);
        usort($consents, static fn (MailConsent $a, MailConsent $b): int => [$b->lastSaidAt(), $b->getId()] <=> [$a->lastSaidAt(), $a->getId()]);

        return $consents;
    }

    #[\Override]
    public function save(MailConsent ...$consents): void
    {
        foreach ($consents as $consent) {
            $this->em->persist($consent);
        }
        $this->em->flush();
    }
}
