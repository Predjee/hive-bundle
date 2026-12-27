<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Gives the templates of a mail about a submission something of your own to show. Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface MailContextProviderInterface
{
    /**
     * @param StatusMailOccasion|null $statusMail the status mail being written, null for the confirmation
     *
     * @return array<string, mixed> Twig context of the mail template
     */
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array;
}
