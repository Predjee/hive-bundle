<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Scheduler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shop\Application\Cart\Later\CartReminders;
use Yiggle\Hive\Shop\Application\Cart\Later\RemindCarts;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class RemindCartsHandler
{
    public function __construct(
        private CartReminders $reminders,
    ) {
    }

    public function __invoke(RemindCarts $message): void
    {
        $this->reminders->remind();
    }
}
