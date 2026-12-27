<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Domain\Model\SenderAddress;

/**
 * @internal
 */
final readonly class MailSender
{
    public function __construct(
        #[Autowire(param: 'yiggle_hive.notifiers.email.default_from_email')]
        private string $defaultFromEmail,
        #[Autowire(param: 'yiggle_hive.notifiers.email.default_from_name')]
        private string $defaultFromName,
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    /**
     * @return array{email: string, name: string}|null null when neither the form nor the bundle has a valid address
     */
    public function of(FormInterface $form): ?array
    {
        $settings = $form->getMailSettings();
        $address = $this->addressOf($form);
        if ($address === null) {
            $this->logger->warning('A mail of form "{form}" is not sent: neither the form nor the bundle has a valid sender address.', [
                'form' => $form->getUuid(),
            ]);

            return null;
        }

        return [
            'email' => $address->email,
            'name' => $settings->getFromName() ?: $this->defaultFromName,
        ];
    }

    /**
     * Whether a mail of the form can go out at all.
     */
    public function canSend(FormInterface $form): bool
    {
        return $this->addressOf($form) instanceof SenderAddress;
    }

    private function addressOf(FormInterface $form): ?SenderAddress
    {
        return SenderAddress::tryFrom($form->getMailSettings()->getFromEmail() ?: $this->defaultFromEmail);
    }
}
