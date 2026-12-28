<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Retention;

use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Submission\Application\Retention\RemovalGuardInterface;
use Yiggle\Hive\Submission\Application\Retention\SubmissionRecordHoldInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Invoices must be kept for the fiscal period, so their submission stays as a record until the last one expires.
 *
 * @internal
 */
final readonly class InvoiceRecordHold implements SubmissionRecordHoldInterface, RemovalGuardInterface
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.commerce.invoices.keep_years')]
        private int $keepYears = 7,
    ) {
    }

    #[\Override]
    public function holds(SubmissionInterface $submission): bool
    {
        $keepFrom = $this->clock->now()->modify(\sprintf('-%d years', $this->keepYears));
        foreach ($this->invoices->forSubmissions([$submission->getUuid()])[$submission->getUuid()] ?? [] as $invoice) {
            if ($invoice->getIssuedAt() > $keepFrom) {
                return true;
            }
        }

        return false;
    }

    #[\Override]
    public function keepsSubmission(SubmissionInterface $submission): bool
    {
        return $this->holds($submission);
    }

    /**
     * Retention lets go of an order once its invoices are old enough, so then this no longer finds any.
     */
    #[\Override]
    public function keepsForm(string $formUuid): bool
    {
        return $this->invoices->existForForm($formUuid);
    }
}
