<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Infrastructure\Doctrine;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountCodeSeries;

/**
 * Leaves out discounts that are limited to a form the editor may not see.
 *
 * @internal
 */
final class DeniedForms
{
    /**
     * @param class-string<DiscountCode>|class-string<DiscountCodeSeries> $class
     * @param literal-string $alias
     * @param list<string> $formUuids
     */
    public static function exclude(QueryBuilder $qb, string $class, string $alias, array $formUuids): void
    {
        if ($formUuids === []) {
            return;
        }
        $limited = $qb->getEntityManager()->createQueryBuilder()
            ->select('denied.uuid')
            ->from($class, 'denied')
            ->join('denied.forms', 'deniedForm')
            ->where('denied = ' . $alias)
            ->andWhere('deniedForm.uuid IN (:deniedForms)');
        $qb->andWhere($qb->expr()->not($qb->expr()->exists($limited->getDQL())))
            ->setParameter('deniedForms', array_values(array_unique($formUuids)), ArrayParameterType::STRING);
    }
}
