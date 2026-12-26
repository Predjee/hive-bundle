<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Webhook\Port;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;

/**
 * The events a context can send besides those of a submission itself, for editors to choose from.
 *
 * @internal
 */
#[AutoconfigureTag]
interface OfferedWebhookEventsInterface
{
    /**
     * @return list<WebhookEvent>
     */
    public function webhookEvents(): array;
}
