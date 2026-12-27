<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Infrastructure\Scheduler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Account\Application\Login\AccountKeys;
use Yiggle\Hive\Account\Application\Login\CleanUpKeys;

/**
 * Keys that no longer open anything.
 *
 * @internal
 */
#[AsMessageHandler]
final readonly class CleanUpKeysHandler
{
    public function __construct(
        private AccountKeys $keys,
    ) {
    }

    public function __invoke(CleanUpKeys $message): void
    {
        $this->keys->cleanUp();
    }
}
