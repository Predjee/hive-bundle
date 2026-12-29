<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Scheduler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ticket\Application\Message\PlanFurtherAhead;
use Yiggle\Hive\Ticket\Application\Planning\TimesFollowPlan;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class PlanFurtherAheadHandler
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private TimesFollowPlan $times,
    ) {
    }

    public function __invoke(PlanFurtherAhead $message): void
    {
        foreach ($this->occasions->all() as $occasion) {
            if ($occasion->usesTimes() && ! $occasion->isCalledOff()) {
                $this->occasions->exclusively($occasion, fn () => $this->times->all($occasion));
            }
        }
    }
}
