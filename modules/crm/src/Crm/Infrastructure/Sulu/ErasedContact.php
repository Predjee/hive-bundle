<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu;

use Doctrine\ORM\EntityManagerInterface;
use Sulu\Bundle\ActivityBundle\Domain\Model\ActivityInterface;
use Sulu\Bundle\ContactBundle\Entity\ContactInterface;
use Sulu\Bundle\TrashBundle\Domain\Model\TrashItemInterface;
use Sulu\Component\Security\Authentication\UserInterface;

/**
 * Sulu keeps a removed contact in its trash and its name in the activity log; somebody who asked to be forgotten is in neither.
 *
 * @internal
 */
final readonly class ErasedContact
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    /**
     * Somebody who logs in to Sulu works here.
     */
    public function isKept(int $contactId): bool
    {
        return $this->em->getRepository(UserInterface::class)->findOneBy([
            'contact' => $contactId,
        ]) !== null;
    }

    public function clean(int $contactId): void
    {
        foreach ([TrashItemInterface::class, ActivityInterface::class] as $kind) {
            $named = $this->em->getRepository($kind)->findBy([
                'resourceKey' => ContactInterface::RESOURCE_KEY,
                'resourceId' => (string) $contactId,
            ]);
            array_walk($named, $this->em->remove(...));
        }
        $this->em->flush();
    }
}
