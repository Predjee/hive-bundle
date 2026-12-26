<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Scheduler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shop\Application\Review\AskForReviews;
use Yiggle\Hive\Shop\Application\Review\ReviewRequests;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class AskForReviewsHandler
{
    public function __construct(
        private ReviewRequests $requests,
    ) {
    }

    public function __invoke(AskForReviews $message): void
    {
        $this->requests->ask();
    }
}
