<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Scheduler;

use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shop\Application\Cleanup\CleanUpShop;
use Yiggle\Hive\Shop\Application\Cleanup\ShopCleanup;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class CleanUpShopHandler
{
    public function __construct(
        private ShopCleanup $cleanup,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(CleanUpShop $message): void
    {
        $this->logger->info('Yiggle Hive: the shop was cleaned up.', $this->cleanup->run());
    }
}
