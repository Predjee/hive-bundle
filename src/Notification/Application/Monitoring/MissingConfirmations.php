<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Monitoring;

use Yiggle\Hive\Notification\Application\Mail\Confirmation\ConfirmationDelivery;
use Yiggle\Hive\Processing\Application\Monitoring\ProcessingSignalProviderInterface;
use Yiggle\Hive\Processing\Application\Monitoring\Signal;
use Yiggle\Hive\Processing\Application\Monitoring\SignalStatus;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Submissions whose confirmation has not gone out in time.
 *
 * @internal
 */
final readonly class MissingConfirmations implements ProcessingSignalProviderInterface
{
    public const string SIGNAL = 'unconfirmed';

    /**
     * Younger confirmations are still on their way through the queue.
     */
    public const int AFTER_MINUTES = 15;

    private const int LIMIT = 100;

    public function __construct(
        private DeliveryQueryInterface $deliveries,
    ) {
    }

    #[\Override]
    public function signals(\DateTimeImmutable $now): array
    {
        return [Signal::counting(self::SIGNAL, $this->deliveries->countUnconfirmed(ConfirmationDelivery::TYPES, self::before($now)), SignalStatus::Warning, [
            'minutes' => self::AFTER_MINUTES,
        ])];
    }

    /**
     * @return list<SubmissionInterface> oldest first
     */
    public function submissions(\DateTimeImmutable $now): array
    {
        return $this->deliveries->findUnconfirmed(ConfirmationDelivery::TYPES, self::before($now), self::LIMIT);
    }

    private static function before(\DateTimeImmutable $now): \DateTimeImmutable
    {
        return $now->modify(\sprintf('-%d minutes', self::AFTER_MINUTES));
    }
}
