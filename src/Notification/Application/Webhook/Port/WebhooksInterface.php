<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Webhook\Port;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Tells the systems connected to a form that something happened, from the queue.
 *
 * @api
 *
 * @use-only
 */
interface WebhooksInterface
{
    /**
     * @param string|null $occurrence tells repeated events of one submission apart, such as the second refund
     */
    public function queue(FormInterface $form, SubmissionInterface $submission, WebhookEvent $event, ?string $occurrence = null): void;
}
