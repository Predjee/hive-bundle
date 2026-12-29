<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ticket\Domain\Model\FormTickets;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Repository\FormTicketsRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineFormTicketsRepository implements FormTicketsRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function ofForm(string $formUuid): ?FormTickets
    {
        return $this->em->find(FormTickets::class, $formUuid);
    }

    #[\Override]
    public function start(FormInterface $form, Occasion $occasion): FormTickets
    {
        $tickets = $this->ofForm($form->getUuid());
        if ($tickets === null) {
            $tickets = new FormTickets($form, $occasion);
            $this->em->persist($tickets);
        }

        return $tickets;
    }

    #[\Override]
    public function remove(FormTickets $tickets): void
    {
        $this->em->remove($tickets);
    }
}
