<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Notification\Application\Mail\Digest\AdminDigestDelivery;
use Yiggle\Hive\Notification\Application\Mail\Message\SendAdminDigest;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class SendAdminDigestHandler
{
    public function __construct(
        private FormRepositoryInterface $forms,
        private AdminDigestDelivery $delivery,
    ) {
    }

    public function __invoke(SendAdminDigest $message): void
    {
        $form = $this->forms->findByUuid($message->formUuid);
        if ($form !== null) {
            $this->delivery->deliver($form);
        }
    }
}
