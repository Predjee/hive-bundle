<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Notification\Application\Webhook\Port\OfferedWebhookEventsInterface;

/**
 * @internal
 */
final readonly class ReturnWebhooks implements OfferedWebhookEventsInterface
{
    #[\Override]
    public function webhookEvents(): array
    {
        return [WebhookEvent::Returned];
    }
}
