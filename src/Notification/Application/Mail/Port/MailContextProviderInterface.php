<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
#[AutoconfigureTag(self::TAG)]
interface MailContextProviderInterface
{
    public const string TAG = 'yiggle_hive.mail_context_provider';

    /**
     * @param StatusMailOccasion|null $statusMail the status mail being written, null for the confirmation
     *
     * @return array<string, mixed> Twig context of the mail template
     */
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array;

    /**
     * @return list<string> the variables the editor's picker offers for the form; variables() may add aliases of them
     */
    public function variableNames(FormInterface $form): array;

    /**
     * @return array<string, string> variables for subject and intro text, keyed by name
     */
    public function variables(FormInterface $form, SubmissionInterface $submission, ReceiptInterface $receipt): array;
}
