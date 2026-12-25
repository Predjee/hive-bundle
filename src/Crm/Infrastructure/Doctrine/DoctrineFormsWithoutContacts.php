<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Crm\Domain\Model\FormWithoutContacts;
use Yiggle\Hive\Crm\Domain\Repository\FormsWithoutContactsInterface;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * @internal
 */
final readonly class DoctrineFormsWithoutContacts implements FormsWithoutContactsInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function contains(FormInterface $form): bool
    {
        return $this->em->find(FormWithoutContacts::class, $form->getUuid()) !== null;
    }

    #[\Override]
    public function add(FormInterface $form): void
    {
        if (! $this->contains($form)) {
            $this->em->persist(new FormWithoutContacts(Form::of($form)));
        }
    }

    #[\Override]
    public function remove(FormInterface $form): void
    {
        $stored = $this->em->find(FormWithoutContacts::class, $form->getUuid());
        $stored === null || $this->em->remove($stored);
    }
}
