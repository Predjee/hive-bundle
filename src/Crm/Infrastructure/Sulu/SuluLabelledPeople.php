<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu;

use Doctrine\ORM\EntityManagerInterface;
use Sulu\Bundle\ContactBundle\Entity\ContactInterface;
use Yiggle\Hive\Crm\Application\People\LabelledPeopleInterface;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;

/**
 * @internal
 */
final readonly class SuluLabelledPeople implements LabelledPeopleInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private PeopleInterface $people,
    ) {
    }

    #[\Override]
    public function withLabel(array $labels): array
    {
        if (! $this->people instanceof SuluPeople) {
            return [];
        }
        $rows = $this->em->createQueryBuilder()
            ->select('DISTINCT contact.id')
            ->from(ContactInterface::class, 'contact')
            ->innerJoin('contact.tags', 'tag')
            ->andWhere('tag.name IN (:labels)')
            ->setParameter('labels', $labels)
            ->getQuery()
            ->getArrayResult();

        return array_map(strval(...), array_column($rows, 'id'));
    }
}
