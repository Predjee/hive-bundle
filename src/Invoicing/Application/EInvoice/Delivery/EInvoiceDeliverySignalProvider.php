<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Delivery;

use Yiggle\Hive\Invoicing\Domain\Repository\EInvoiceDeliveryRepositoryInterface;
use Yiggle\Hive\Processing\Application\Monitoring\ProcessingHealth;
use Yiggle\Hive\Processing\Application\Monitoring\ProcessingSignalProviderInterface;
use Yiggle\Hive\Processing\Application\Monitoring\Signal;
use Yiggle\Hive\Processing\Application\Monitoring\SignalStatus;

/**
 * E-invoices a channel refused, or that ran out of attempts; the invoice's view shows the error.
 *
 * @internal
 */
final readonly class EInvoiceDeliverySignalProvider implements ProcessingSignalProviderInterface
{
    public const string FAILED = 'e_invoices_failed';

    public function __construct(
        private EInvoiceDeliveryRepositoryInterface $deliveries,
    ) {
    }

    #[\Override]
    public function signals(\DateTimeImmutable $now): array
    {
        $failed = $this->deliveries->countFailed();

        return [new Signal(self::FAILED, ProcessingHealth::countStatus($failed, SignalStatus::Warning), $failed)];
    }

    #[\Override]
    public function thresholds(): array
    {
        return [];
    }
}
