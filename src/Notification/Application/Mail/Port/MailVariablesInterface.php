<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Variables of your own that an editor can put in the subject and the text of a mail, such as `{{membership}}`. Autoconfigured
 * services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface MailVariablesInterface
{
    /**
     * @return list<string> the variables the editor's picker offers for the form; variables() may add aliases of them
     */
    public function variableNames(FormInterface $form): array;

    /**
     * @param Money|null $total what the answers cost, null for a form without prices
     *
     * @return array<string, string> variables for subject and intro text, keyed by name
     */
    public function variables(FormInterface $form, SubmissionInterface $submission, ?Money $total): array;
}
