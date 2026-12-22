<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application\Admin;

use Yiggle\Hive\Ordering\Application\OfflinePayment\UnpaidOfflineOrdersInterface;
use Yiggle\Hive\Payment\Application\Export\LatestPaymentStatusesInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Submission\Application\Admin\SubmissionListColumnInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * An order paid in cash or by transfer has no payment of a provider; while its money is out, it is open as well.
 *
 * @internal
 */
final readonly class PaymentStatusSubmissionListColumn implements SubmissionListColumnInterface
{
    public function __construct(
        private LatestPaymentStatusesInterface $payments,
        private UnpaidOfflineOrdersInterface $unpaidOffline,
    ) {
    }

    #[\Override]
    public function columns(array $submissions, string $locale): array
    {
        if ($submissions === []) {
            return [];
        }
        $uuids = array_map(static fn (SubmissionInterface $submission): string => $submission->getUuid(), $submissions);
        $statuses = $this->payments->latestStatusesOf($uuids);
        $unpaid = array_flip($this->unpaidOffline->unpaidAmong(array_values(array_diff($uuids, array_keys($statuses)))));

        $columns = [];
        foreach ($uuids as $uuid) {
            $status = $statuses[$uuid] ?? (isset($unpaid[$uuid]) ? PaymentStatus::Open : null);
            $columns[$uuid] = [
                'paymentStatus' => $status?->value,
            ];
        }

        return $columns;
    }
}
