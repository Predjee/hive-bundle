<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailWording;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What the confirmation says when the editor wrote nothing, for something of your own that somebody can do with a form. The first one with an
 * answer counts, by tag priority; ours are at 0 for tickets and below for everything else. Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface MailWordingInterface
{
    /**
     * In the current locale, which is that of the form.
     *
     * @return MailWording|null null when this submission is not yours
     */
    public function wording(FormInterface $form, SubmissionInterface $submission): ?MailWording;
}
