<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Symfony;

use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailConditions;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * A receiver with conditions only gets the mail when the visible answers meet them; an invalid address is skipped.
 *
 * @internal
 */
final readonly class AdminMailReceivers
{
    public function __construct(
        private MailConditions $conditions,
    ) {
    }

    /**
     * @return bool whether anyone receives the mail
     */
    public function address(Email $email, FormInterface $form, SubmissionInterface $submission): bool
    {
        $visibleData = $this->conditions->visibleData($form, $submission);
        $addressed = false;
        foreach ($form->getMailSettings()->adminMail()->receivers() as $receiver) {
            $emailAddress = $receiver['email'] ?? null;
            if (! \is_string($emailAddress) || ! filter_var($emailAddress, \FILTER_VALIDATE_EMAIL) || ! $this->conditions->meets($receiver['conditions'] ?? null, $visibleData)) {
                continue;
            }
            $address = new Address($emailAddress, (string) ($receiver['name'] ?? ''));
            match ($receiver['receiverType'] ?? 'to') {
                'cc' => $email->addCc($address),
                'bcc' => $email->addBcc($address),
                default => $email->addTo($address),
            };
            $addressed = true;
        }

        return $addressed;
    }
}
