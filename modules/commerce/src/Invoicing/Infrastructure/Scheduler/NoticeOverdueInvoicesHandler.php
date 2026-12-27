<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Scheduler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Invoicing\Application\Overdue\Message\NoticeOverdueInvoices;
use Yiggle\Hive\Invoicing\Application\Overdue\OverdueNotices;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class NoticeOverdueInvoicesHandler
{
    public function __construct(
        private OverdueNotices $notices,
    ) {
    }

    public function __invoke(NoticeOverdueInvoices $message): void
    {
        $this->notices->notice();
    }
}
