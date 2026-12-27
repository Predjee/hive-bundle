<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Notification\Application\Webhook\Port\WebhooksInterface;
use Yiggle\Hive\Returns\Domain\Event\ReturnChangedEvent;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\ReturnOrigin;
use Yiggle\Hive\Returns\Domain\ReturnState;

/**
 * Tells other systems, and the customer by mail.
 *
 * @internal
 */
final readonly class ReturnNews
{
    public function __construct(
        private EventDispatcherInterface $events,
        private WebhooksInterface $webhooks,
        private ReturnMails $mails,
    ) {
    }

    public function tell(CustomerReturn $return, bool $tellCustomer): void
    {
        $order = $return->getOrder();
        $this->events->dispatch(new ReturnChangedEvent($order, $return->getNumber(), $return->getState(), $return->units()));
        $this->webhooks->queue($order->getSubmission()->getForm(), $order->getSubmission(), WebhookEvent::Returned, $return->getNumber() . '-' . $return->getState()->value);
        if ($tellCustomer) {
            $this->mails->toCustomer($return);
        }
        if ($return->getState() === ReturnState::Announced && $return->getOrigin() === ReturnOrigin::Customer) {
            $this->mails->toShop($return);
        }
    }
}
