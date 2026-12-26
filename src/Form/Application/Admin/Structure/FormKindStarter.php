<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Structure;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindDefaultsInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindInterface;
use Yiggle\Hive\Form\Application\Kind\StarterField;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Condition\ConditionFieldReference;
use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\Condition\ConditionRule;
use Yiggle\Hive\Form\Domain\Condition\ConditionSet;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;

/**
 * Gives a new form the steps and fields its kind starts with, in the form's language.
 *
 * @internal
 */
final readonly class FormKindStarter
{
    private const string DOMAIN = 'yiggle_hive';

    public function __construct(
        private TranslatorInterface $translator,
        private FormLocale $locale,
    ) {
    }

    public function fill(Form $form, FormKindInterface $kind): void
    {
        $locale = $this->locale->of($form);
        $steps = [];
        foreach ($form->getSteps() as $step) {
            $steps[(string) $step->getKindStep()] = $step;
        }
        foreach ($kind->requiredSteps() as $required) {
            if ($required->translationKey !== null) {
                $steps[$required->key]->retitle($this->translator->trans($required->translationKey, [], self::DOMAIN, $locale));
            }
        }
        if ($kind instanceof FormKindDefaultsInterface) {
            foreach ($kind->starterFields() as $position => $starter) {
                $steps[$starter->step]->addStepField($this->field($steps[$starter->step], $starter, $locale)->placeAt($position));
            }
            $form->changeSubmissionSettings($form->getSubmissionSettings()->withSummary(true));
            $this->confirm($form, $kind->starterFields());
        }
    }

    private function field(Step $step, StarterField $starter, string $locale): StepField
    {
        $field = new Field();
        $field->rename($starter->name);
        $field->relabel($this->translator->trans($starter->label, [], self::DOMAIN, $locale));
        $field->changeType($starter->type);
        $field->configure($starter->config);
        $placed = new StepField($step, $field)->makeRequired($starter->placement->required)->resize($starter->placement->width);

        return $starter->placement->shownWith === null ? $placed : $placed->showWhen(new ConditionSet(rules: [
            new ConditionRule(new ConditionFieldReference($step->getUuid(), $starter->placement->shownWith), ConditionOperator::IsChecked),
        ]));
    }

    /**
     * @param list<StarterField> $fields
     */
    private function confirm(Form $form, array $fields): void
    {
        $email = array_find($fields, static fn (StarterField $field): bool => $field->type === CoreFieldType::EMAIL);
        $mail = $form->getMailSettings()->customerMail();
        if ($email !== null && $mail->toField() === null) {
            $form->changeMailSettings($form->getMailSettings()->withCustomerMail($mail->withToField($email->name)->withReceipt(true)->withFormCopy(true)));
        }
    }
}
