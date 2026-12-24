<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Symfony;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\BodyRendererInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\ComposedMail;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Composition\SubmissionMailComposer;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Upload\Application\Storage\FileStorageInterface;

/**
 * A composed submission mail as a Symfony email, rendered now so a queued mail needs no request, with its files.
 *
 * @internal
 */
final readonly class SubmissionEmails
{
    public function __construct(
        private SubmissionMailComposer $composer,
        private ?FileStorageInterface $files = null,
        private ?BodyRendererInterface $renderer = null,
    ) {
    }

    /**
     * Null when there is no valid sender address.
     *
     * @param array{subject: string, text: string, occasion: StatusMailOccasion}|null $statusMail
     */
    public function compose(FormInterface $form, SubmissionInterface $submission, bool $isAdmin, ?array $statusMail = null): ?TemplatedEmail
    {
        $mail = $this->composer->compose($form, $submission, $isAdmin, $statusMail);

        return $mail === null ? null : $this->email($mail, $submission);
    }

    private function email(ComposedMail $mail, SubmissionInterface $submission): TemplatedEmail
    {
        $email = new TemplatedEmail()
            ->from(new Address($mail->envelope->fromEmail, $mail->envelope->fromName))
            ->subject($mail->subject)
            ->htmlTemplate($mail->envelope->branding->htmlTemplate)
            ->textTemplate($mail->envelope->branding->textTemplate)
            ->context($mail->context);
        $this->renderer?->render($email);
        foreach ($mail->attachments->files as $file) {
            $email->attach($file->content, $file->filename, $file->mimeType);
        }
        foreach ($this->files === null ? [] : $mail->attachments->uploads as $file) {
            $stream = $this->files?->readStream($submission->getUuid(), $file->id);
            if (\is_resource($stream)) {
                $email->attach($stream, $file->name, $file->mimeType);
            }
        }

        return $email;
    }
}
