<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Scheduler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Invoicing\Application\Overdue\InvoiceReminders;
use Yiggle\Hive\Invoicing\Application\Overdue\Message\SendInvoiceReminders;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class SendInvoiceRemindersHandler
{
    public function __construct(
        private InvoiceReminders $reminders,
    ) {
    }

    public function __invoke(SendInvoiceReminders $message): void
    {
        $this->reminders->send();
    }
}
