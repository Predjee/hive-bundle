<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Yiggle\Hive\Crm\Application\Consent\MailConsents;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Crm\Domain\Model\MailConsent;
use Yiggle\Hive\Crm\Domain\Repository\MailConsentRepositoryInterface;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Answers\AnswersByRoleInterface;
use Yiggle\Hive\Submission\Application\Security\UrlOrigin;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * A ticked field that is used for permission to mail. Left empty says nothing: it does not take back an earlier yes.
 *
 * @internal
 */
final readonly class ConsentOfSender
{
    public function __construct(
        private AnswersByRoleInterface $answers,
        private MailConsents $consents,
        private MailConsentRepositoryInterface $stored,
        private FormLocaleInterface $locale,
    ) {
    }

    public function keep(SubmissionInterface $submission, Person $person): void
    {
        $isTicked = \in_array($this->answers->of($submission)->answer(FieldRole::MailConsent), [true, 1, '1', 'true', 'on', 'yes'], true);
        if (! $isTicked || $this->isKept($submission, $person)) {
            return;
        }
        $form = $submission->answeredForm();
        $this->consents->give(new MailConsent(
            $person->id,
            $submission,
            self::words($form),
            $this->locale->of($submission->getForm()),
            UrlOrigin::of($submission->getReturnUrl()),
            $submission->getCreatedAt(),
        ), $person);
    }

    /**
     * The queue may try again after a failure further on.
     */
    private function isKept(SubmissionInterface $submission, Person $person): bool
    {
        return array_any($this->stored->ofContacts([$person->id]), static fn (MailConsent $consent): bool => $consent->isOf($submission->getUuid()));
    }

    private static function words(FormInterface $form): string
    {
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                if ($stepField->getField()->getSetting('role') === FieldRole::MailConsent->value) {
                    return $stepField->getField()->getLabel();
                }
            }
        }

        return '';
    }
}
