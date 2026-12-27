<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Application\Condition\ConditionFieldTypes;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Notification\Application\Webhook\Port\OfferedWebhookEventsInterface;

/**
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class NotificationAdmin extends Admin
{
    public const string CONFIG_KEY = 'yiggle_hive_notification';

    /**
     * @param iterable<OfferedWebhookEventsInterface> $offers
     */
    public function __construct(
        private readonly FormPaymentProfileInterface $payments,
        private readonly ConditionFieldTypes $fieldTypes,
        #[AutowireIterator(OfferedWebhookEventsInterface::class)]
        private readonly iterable $offers = [],
    ) {
    }

    /**
     * @return array{webhookEvents: list<string>, fieldTypes: array<string, array<string, mixed>>}
     */
    #[\Override]
    public function getConfig(): array
    {
        return [
            'webhookEvents' => array_map(static fn (WebhookEvent $event): string => $event->value, $this->webhookEvents()),
            'fieldTypes' => $this->fieldTypes->all(),
        ];
    }

    /**
     * @return list<WebhookEvent>
     */
    private function webhookEvents(): array
    {
        $events = [WebhookEvent::Cancelled];
        if ($this->payments->offersPayments()) {
            $events = [...$events, WebhookEvent::Refunded, WebhookEvent::PaymentReceived, WebhookEvent::InvoiceOverdue];
        }
        foreach ($this->offers as $offer) {
            $events = [...$events, ...$offer->webhookEvents()];
        }

        return $events;
    }

    #[\Override]
    public function getConfigKey(): string
    {
        return self::CONFIG_KEY;
    }
}
