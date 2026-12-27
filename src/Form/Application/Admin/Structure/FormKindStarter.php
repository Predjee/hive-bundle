<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Structure;

use Yiggle\Hive\Form\Application\Kind\FormKindDefaultsInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindMailsInterface;
use Yiggle\Hive\Form\Domain\Model\Form;

/**
 * Gives a new form the steps and fields its kind starts with, in the form's language.
 *
 * @internal
 */
final readonly class FormKindStarter
{
    public function __construct(
        private StarterFields $fields,
    ) {
    }

    public function fill(Form $form, FormKindInterface $kind): void
    {
        $steps = [];
        foreach ($form->getSteps() as $step) {
            $steps[(string) $step->getKindStep()] = $step;
        }
        foreach ($kind->requiredSteps() as $required) {
            if ($required->translationKey !== null) {
                $steps[$required->key]->retitle($this->fields->text($form, $required->translationKey));
            }
        }
        if ($kind instanceof FormKindDefaultsInterface) {
            $this->fields->place($form, $steps, $kind->starterFields());
            $form->changeSubmissionSettings($form->getSubmissionSettings()->withSummary(true));
            $this->confirm($form, StarterFields::emailOf($kind->starterFields()));
        }
        if ($kind instanceof FormKindMailsInterface) {
            $form->changeMailSettings($form->getMailSettings()->withStatusMailsOn($kind->mailsFromTheStart()));
        }
    }

    private function confirm(Form $form, ?string $emailField): void
    {
        $mail = $form->getMailSettings()->customerMail();
        if ($emailField !== null && $mail->toField() === null) {
            $form->changeMailSettings($form->getMailSettings()->withCustomerMail($mail->withToField($emailField)->withReceipt(true)->withFormCopy(true)));
        }
    }
}
