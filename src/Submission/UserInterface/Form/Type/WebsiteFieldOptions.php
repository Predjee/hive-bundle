<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Form\FormTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\CalculatedFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypes;

/**
 * The Symfony form type and options of a question on the website, before its conditions apply.
 *
 * @internal
 */
final readonly class WebsiteFieldOptions
{
    public function __construct(
        private FieldTypeRegistryInterface $registry,
        private WebsiteFieldTypes $websiteTypes,
    ) {
    }

    /**
     * Whether the site still has its type. One of a part that was turned off is left out, so the rest of the form keeps working.
     */
    public function knows(StepField $stepField): bool
    {
        return $this->registry->has($stepField->getField()->getType());
    }

    /**
     * @return array{class-string<FormTypeInterface<mixed>>, array<string, mixed>}
     */
    public function ofStepField(StepField $stepField): array
    {
        $field = $stepField->getField();
        $config = $field->getConfig();
        $website = $this->websiteTypes->get($field->getType());

        $options = $website->buildSymfonyOptions($config);
        $options['label'] = $config['label'] ?? $field->getLabel();
        $options['required'] = $stepField->isRequired();
        $options['constraints'] = $this->registry->get($field->getType())->getConstraints([
            ...$config,
            'required' => $stepField->isRequired(),
        ]);
        $options['row_attr'] = array_replace($options['row_attr'] ?? [], [
            'class' => trim(($options['row_attr']['class'] ?? '') . ' hive-field'),
            'data-hive-width' => $stepField->getWidth() ?: 12,
        ]);

        return [$website->getSymfonyType(), $options];
    }

    /**
     * Null for a row field without a known type or a name.
     *
     * @param array<string, mixed> $fieldConfig
     * @return array{class-string<FormTypeInterface<mixed>>, array<string, mixed>}|null
     */
    public function ofRowField(array $fieldConfig): ?array
    {
        $type = (string) ($fieldConfig['type'] ?? '');
        $name = (string) ($fieldConfig['name'] ?? '');
        if ($type === '' || $name === '' || ! $this->registry->has($type)) {
            return null;
        }

        $website = $this->websiteTypes->get($type);
        $options = $website->buildSymfonyOptions($fieldConfig);
        $options['label'] = $fieldConfig['label'] ?? $options['label'] ?? $name;
        $options['required'] = (bool) ($fieldConfig['required'] ?? $options['required'] ?? false);
        $options['constraints'] = $this->registry->get($type)->getConstraints($fieldConfig);
        $width = (int) ($fieldConfig['width'] ?? 12);
        $options['row_attr'] = array_merge($options['row_attr'] ?? [], [
            'data-hive-width' => $width,
            'class' => trim(($options['row_attr']['class'] ?? '') . ' hive-field-wrapper'),
        ]);
        $options['attr'] = array_merge($options['attr'] ?? [], [
            'data-hive-width' => $width,
        ]);

        return [$website->getSymfonyType(), $options];
    }

    /**
     * A field the site answers itself shows the answer it has now, and is not asked.
     *
     * @param array<string, mixed>                $options
     * @param array<string, array<string, mixed>> $answers
     *
     * @return array<string, mixed>
     */
    public function calculated(string $type, array $options, array $answers, mixed $result = null): array
    {
        if (! $this->registry->get($type) instanceof CalculatedFieldTypeInterface) {
            return $options;
        }
        $options = [
            ...$options,
            'required' => false,
            'disabled' => true,
        ];
        if ($result !== null) {
            $options['data'] = $result;
        }

        return is_a($this->websiteTypes->get($type)->getSymfonyType(), CalculationType::class, true) ? [
            ...$options,
            'answers' => $answers,
        ] : $options;
    }
}
