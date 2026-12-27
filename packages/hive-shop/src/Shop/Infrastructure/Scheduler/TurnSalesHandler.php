<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Scheduler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shop\Application\Sale\SaleTurns;
use Yiggle\Hive\Shop\Application\Sale\TurnSales;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class TurnSalesHandler
{
    public function __construct(
        private SaleTurns $turns,
    ) {
    }

    public function __invoke(TurnSales $message): void
    {
        $this->turns->run();
    }
}
