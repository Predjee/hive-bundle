<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OfflinePayment;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;
use Yiggle\Hive\Shared\Domain\Refusal\RefusesAsAWhole;

/**
 * The reason is a translation key under `yiggle_hive.commerce.offline_payment.errors` in the `admin` domain.
 *
 * @internal
 */
final class OfflinePaymentNotPossible extends \DomainException implements RefusedChangeInterface
{
    use RefusesAsAWhole;

    public const string NOT_OFFLINE = 'not_offline';

    public const string NOT_OPEN = 'not_open';

    public const string WRONG_DAY = 'wrong_day';

    public const string INVOICED = 'invoiced';

    public const string WRONG_AMOUNT = 'wrong_amount';

    public const string NOTHING_RECEIVED = 'nothing_received';

    public const string NO_REASON = 'no_reason';

    public const string NOT_OVERPAID = 'not_overpaid';

    private function __construct(
        public readonly string $reason,
    ) {
        parent::__construct('yiggle_hive.commerce.offline_payment.errors.' . $reason);
    }

    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
