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
#[AutoconfigureTag(self::TAG)]
interface OfferedWebhookEventsInterface
{
    public const string TAG = 'yiggle_hive.offered_webhook_events';

    /**
     * @return list<WebhookEvent>
     */
    public function webhookEvents(): array;
}
