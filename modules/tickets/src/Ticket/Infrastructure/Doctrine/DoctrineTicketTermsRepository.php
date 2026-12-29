<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ticket\Domain\Model\TicketTerms;
use Yiggle\Hive\Ticket\Domain\Repository\TicketTermsRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineTicketTermsRepository implements TicketTermsRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function ofForm(string $formUuid): ?TicketTerms
    {
        return $this->em->find(TicketTerms::class, $formUuid);
    }

    #[\Override]
    public function all(): array
    {
        return $this->em->getRepository(TicketTerms::class)->findAll();
    }

    #[\Override]
    public function start(FormInterface $form): TicketTerms
    {
        $terms = $this->ofForm($form->getUuid());
        if ($terms === null) {
            $terms = new TicketTerms($form);
            $this->em->persist($terms);
        }

        return $terms;
    }

    #[\Override]
    public function remove(TicketTerms $terms): void
    {
        $this->em->remove($terms);
    }
}
