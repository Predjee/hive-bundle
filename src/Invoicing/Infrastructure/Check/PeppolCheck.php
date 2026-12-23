<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Check;

use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolAccessPoints;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\DashboardSetupCheckInterface;

/**
 * Asks the access point whether it can send, so a missing key or company shows before the first invoice.
 *
 * @internal
 */
final readonly class PeppolCheck implements DashboardSetupCheckInterface
{
    private const string LABEL = 'Peppol e-invoices';

    public function __construct(
        private PeppolAccessPoints $accessPoints,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        if (! $this->accessPoints->isEnabled()) {
            return [CheckResult::skipped(self::LABEL, 'Off; business customers get the e-invoice by mail.')];
        }
        if (! $this->accessPoints->isKnown()) {
            return [CheckResult::error(self::LABEL, \sprintf('No access point "%s"; tag one with #[AsPeppolAccessPoint] or set yiggle_hive.commerce.invoices.peppol.access_point.', $this->accessPoints->alias()))];
        }
        $problems = $this->accessPoints->current()?->setupProblems() ?? [];
        if ($problems !== []) {
            return array_map(static fn (string $problem): CheckResult => CheckResult::error(self::LABEL, $problem), $problems);
        }

        return [CheckResult::ok(self::LABEL, \sprintf('Sending through %s.', $this->accessPoints->alias()))];
    }
}
