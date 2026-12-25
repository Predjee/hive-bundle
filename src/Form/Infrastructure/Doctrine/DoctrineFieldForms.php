<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Form\Domain\Repository\FieldFormsInterface;

/**
 * @internal
 */
final readonly class DoctrineFieldForms implements FieldFormsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[\Override]
    public function formOf(string $fieldUuid): ?FormInterface
    {
        $stepField = $this->entityManager->getRepository(StepField::class)->findOneBy([
            'field' => $fieldUuid,
        ]);

        return $stepField?->getStep()->getForm();
    }
}
