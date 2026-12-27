<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Checkout;

use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Shop\Application\Delivery\DeliveryOptions;

/**
 * What a checkout still has to ask, wherever the editor put the questions.
 *
 * @internal
 */
final class CheckoutQuestions
{
    private const string TERMS = 'terms';

    private function __construct()
    {
    }

    public static function asksDelivery(FormInterface $form): bool
    {
        return self::has($form, static fn (StepField $field): bool => $field->getField()->getOptionSource() === DeliveryOptions::SOURCE);
    }

    /**
     * The customer agrees to terms nobody can read.
     */
    public static function hidesTheTerms(FormInterface $form): bool
    {
        return self::has($form, static function (StepField $stepField): bool {
            $field = $stepField->getField();
            $link = $field->getSetting('linkUrl');

            return $field->getName() === self::TERMS && $field->getType() === CoreFieldType::CONSENT && (! \is_string($link) || trim($link) === '');
        });
    }

    /**
     * Whether the confirmation carries a file, such as the terms, for the customer to keep.
     */
    public static function mailsDocuments(FormInterface $form): bool
    {
        $mail = $form->getMailSettings()->customerMail();

        return ! $mail->isDisabled() && array_any($mail->textBlocks(), static fn (array $block): bool => ($block['files'] ?? []) !== []);
    }

    /**
     * @param \Closure(StepField): bool $matches
     */
    private static function has(FormInterface $form, \Closure $matches): bool
    {
        return array_any([...$form->getSteps()], static fn (Step $step): bool => array_any($step->getStepFields(), $matches));
    }
}
