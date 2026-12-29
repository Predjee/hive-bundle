<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormBrand;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormBrandRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;

/**
 * @internal
 *
 * @extends ServiceEntityRepository<FormBrand>
 */
final class FormBrandRepository extends ServiceEntityRepository implements FormBrandRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FormBrand::class);
    }

    #[\Override]
    public function overridesOf(FormInterface $form): BrandOverrides
    {
        return $this->entry($form)?->overrides() ?? BrandOverrides::none();
    }

    #[\Override]
    public function lookOf(FormInterface $form): ?string
    {
        return $this->entry($form)?->getLook();
    }

    #[\Override]
    public function save(FormInterface $form, ?BrandColor $primaryColor, ?BrandLogo $logo, ?string $look = null): void
    {
        $entry = $this->entry($form);
        if ($entry === null) {
            if ($primaryColor === null && $logo === null && $look === null) {
                return;
            }
            $entry = new FormBrand(Form::of($form));
            $this->getEntityManager()->persist($entry);
        }
        $entry->rebrand($primaryColor, $logo);
        $entry->wear($look);
    }

    #[\Override]
    public function countWithOwnColor(): int
    {
        return (int) $this->createQueryBuilder('brand')
            ->select('COUNT(brand.form)')
            ->where('brand.primaryColor IS NOT NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function entry(FormInterface $form): ?FormBrand
    {
        foreach ($this->getEntityManager()->getUnitOfWork()->getScheduledEntityInsertions() as $entity) {
            if ($entity instanceof FormBrand && $entity->getForm() === $form) {
                return $entity;
            }
        }

        return $this->find([
            'form' => $form->getUuid(),
        ]);
    }
}
