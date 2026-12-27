<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Notification\Application\Mail\Message\SendAdminDigest;
use Yiggle\Hive\Notification\Application\Mail\Message\SendAdminDigests;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class SendAdminDigestsHandler
{
    public function __construct(
        private FormRepositoryInterface $forms,
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(SendAdminDigests $message): void
    {
        foreach ($this->forms->findAll() as $form) {
            if ($form->getMailSettings()->adminMail()->mode() === AdminMailMode::DailyDigest) {
                $this->bus->dispatch(new SendAdminDigest($form->getUuid()));
            }
        }
    }
}
