<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailFile;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Files another context attaches to the mail to the customer.
 *
 * @internal
 */
#[AutoconfigureTag(self::TAG)]
interface MailAttachmentProviderInterface
{
    public const string TAG = 'yiggle_hive.mail_attachment_provider';

    /**
     * @return list<MailFile>
     */
    public function attachments(FormInterface $form, SubmissionInterface $submission, bool $statusMail): array;
}
