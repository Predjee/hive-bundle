<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderProgress;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * Which orders may go out now, for a query with the fulfilment as `f`, the order as `o` and its submission as `submission`. It says
 * the same as {@see OrderProgress::mayGoOut()}.
 *
 * @internal
 */
final class GoingOut
{
    public const string CONDITION = '(f.state = :open AND submission.progress.status <> :cancelled AND (o.lifecycle.state IN (:paid) OR (o.lifecycle.state = :placed AND (o.totalMinor = 0 OR (f.beforePayment = true AND o.paymentMethod = :offline)))))';

    private function __construct()
    {
    }

    public static function fill(QueryBuilder $query): QueryBuilder
    {
        return $query
            ->setParameter('open', FulfilmentState::Open->value)
            ->setParameter('cancelled', SubmissionStatus::Cancelled->value)
            ->setParameter('paid', [OrderState::Paid->value, OrderState::PartiallyRefunded->value])
            ->setParameter('placed', OrderState::Placed->value)
            ->setParameter('offline', OrderPaymentMethod::Offline->value);
    }
}
