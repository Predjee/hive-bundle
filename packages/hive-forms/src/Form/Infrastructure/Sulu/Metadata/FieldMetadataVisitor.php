<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Metadata;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadataVisitorInterface;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSections;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Application\Pricing\NoPaymentProfile;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsConditions;

/**
 * @internal
 */
final readonly class FieldMetadataVisitor implements FormMetadataVisitorInterface
{
    /**
     * The builder receives the step field types through `schema.types`, and the currency the form's prices are entered
     * in through its `currency` option; `sellsToBusinesses` tells whether net prices are the common choice.
     */
    public const string BUILDER_FIELD_TYPE = 'hive_steps_builder';

    public function __construct(
        private TranslatorInterface $translator,
        private ConditionFieldMetadataFactory $conditionFields,
        private FieldTypePalette $palette,
        private ?FormRepositoryInterface $forms = null,
        private FormPaymentProfileInterface $payments = new NoPaymentProfile(),
    ) {
    }

    #[\Override]
    public function visitFormMetadata(FormMetadata $formMetadata, string $locale, array $metadataOptions = []): void
    {
        if ($formMetadata->getKey() !== 'hive_form_steps') {
            return;
        }

        $formId = $metadataOptions['id'] ?? null;
        $form = \is_string($formId) && $formId !== '' ? $this->forms?->findByUuid($formId) : null;

        $stepType = new FormMetadata();
        $stepType->setKey('step');
        $stepType->setTitle($this->trans('yiggle_hive.form.step', $locale), $locale);
        $this->addStepFields($stepType, $locale);
        $fieldsBlock = $this->palette->fieldsBlock($form, $locale);
        $fieldsBlock->setLabel($this->trans('yiggle_hive.form.fields', $locale), $locale);
        $stepType->addItem($fieldsBlock);

        $stepsBlock = $this->stepsBlock($form, $locale);
        $stepsBlock->addType($stepType);
        $formMetadata->addItem($stepsBlock);
    }

    private function stepsBlock(?FormInterface $form, string $locale): FieldMetadata
    {
        $stepsBlock = new FieldMetadata('steps');
        $stepsBlock->setType(self::BUILDER_FIELD_TYPE);
        $stepsBlock->setLabel($this->trans('yiggle_hive.form.steps', $locale), $locale);
        $stepsBlock->setDefaultType('step');
        $stepsBlock->setMinOccurs(1);
        $stepsBlock->setDisabledCondition(SettingsConditions::disabledFor(FormSettingsSections::STEPS));
        if ($form !== null) {
            $stepsBlock->addOption(self::option('currency', $this->payments->currency($form)));
            $stepsBlock->addOption(self::option('sellsToBusinesses', $this->payments->sellsToBusinesses($form)));
        }

        return $stepsBlock;
    }

    private function addStepFields(FormMetadata $stepType, string $locale): void
    {
        $titleField = new FieldMetadata('title');
        $titleField->setType('text_line');
        $titleField->setLabel($this->trans('yiggle_hive.form.step_title', $locale), $locale);
        $titleField->setRequired(true);
        $stepType->addItem($titleField);

        $instructionField = new FieldMetadata('stepInstruction');
        $instructionField->setType('text_area');
        $instructionField->setLabel($this->trans('yiggle_hive.form.step_instruction', $locale), $locale);
        $stepType->addItem($instructionField);

        $stepType->addItem($this->conditionFields->createConditionField('step', $locale));
        $stepType->addItem($this->conditionFields->createIdField());
    }

    private static function option(string $name, mixed $value): OptionMetadata
    {
        $option = new OptionMetadata();
        $option->setName($name);
        $option->setValue($value);

        return $option;
    }

    private function trans(string $key, string $locale): string
    {
        return $this->translator->trans($key, [], 'admin', $locale);
    }
}
