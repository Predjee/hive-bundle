<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu;

use Doctrine\ORM\EntityManagerInterface;
use Sulu\Bundle\ContactBundle\Entity\ContactInterface;
use Sulu\Bundle\TagBundle\Tag\TagInterface;
use Sulu\Bundle\TagBundle\Tag\TagManagerInterface;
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
        private TagManagerInterface $tags,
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

    #[\Override]
    public function label(string $contactId, array $labels): void
    {
        $contact = $this->people instanceof SuluPeople && ctype_digit($contactId) ? $this->em->find(ContactInterface::class, (int) $contactId) : null;
        if ($contact === null) {
            return;
        }
        $has = array_map(static fn (TagInterface $tag): string => mb_strtolower($tag->getName()), $contact->getTags()->toArray());
        foreach ($labels as $label) {
            \in_array(mb_strtolower($label), $has, true) || $contact->addTag($this->tags->findOrCreateByName($label));
        }
        $this->em->flush();
    }
}
