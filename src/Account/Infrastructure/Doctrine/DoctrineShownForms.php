<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Account\Domain\Model\FormShownInAccount;
use Yiggle\Hive\Account\Domain\Repository\ShownFormsInterface;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * @internal
 */
final readonly class DoctrineShownForms implements ShownFormsInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function contains(FormInterface $form): bool
    {
        return $this->em->find(FormShownInAccount::class, $form->getUuid()) !== null;
    }

    #[\Override]
    public function add(FormInterface $form): void
    {
        if (! $this->contains($form)) {
            $this->em->persist(new FormShownInAccount(Form::of($form)));
        }
    }

    #[\Override]
    public function remove(FormInterface $form): void
    {
        $stored = $this->em->find(FormShownInAccount::class, $form->getUuid());
        $stored === null || $this->em->remove($stored);
    }
}
