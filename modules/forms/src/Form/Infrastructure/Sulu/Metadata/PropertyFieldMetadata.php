<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Metadata;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * One property a field type declares, without the types of a block.
 *
 * @phpstan-import-type SuluParam from FieldMetadataFactory
 * @phpstan-import-type SuluPropertyConfig from FieldMetadataFactory
 *
 * @internal
 */
final readonly class PropertyFieldMetadata
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param SuluPropertyConfig $config
     */
    public function of(string $name, array $config, string $locale): FieldMetadata
    {
        $field = new FieldMetadata($name);
        $field->setType($config['type'] ?? 'text_line');
        $field->setColSpan((int) ($config['colspan'] ?? 12));

        $label = $this->translator->trans($config['meta']['title'] ?? ('yiggle_hive.form.field.' . $name), [], 'admin', $locale);
        if ($field->getType() === 'checkbox') {
            $field->addOption(FieldSettingsMetadata::inlineLabel($label, $locale));
        } else {
            $field->setLabel($label, $locale);
        }

        if (isset($config['meta']['info_text'])) {
            $field->setDescription($this->translator->trans($config['meta']['info_text'], [], 'admin', $locale), $locale);
        }
        if (isset($config['visibleCondition'])) {
            $field->setVisibleCondition((string) $config['visibleCondition']);
        }
        if (isset($config['disabledCondition'])) {
            $field->setDisabledCondition((string) $config['disabledCondition']);
        }
        foreach ($config['params'] ?? [] as $param) {
            if ($param['name'] !== '') {
                $field->addOption($this->option($param, $locale));
            }
        }

        return $field;
    }

    /**
     * @param SuluParam $param
     */
    private function option(array $param, string $locale): OptionMetadata
    {
        $option = new OptionMetadata();
        $option->setName((string) $param['name']);
        $type = (string) ($param['type'] ?? 'string');
        $option->setType($type);
        $value = $param['value'] ?? null;
        if ($type !== 'collection') {
            // Sulu takes a switch's default only as a boolean.
            $option->setValue(\is_bool($value) || \is_string($value) ? $value : json_encode($value));

            return $option;
        }

        foreach (array_filter((array) $value, static fn (mixed $row): bool => isset($row['name'])) as $row) {
            $option->addValueOption($this->choice($row, $locale));
        }

        return $option;
    }

    /**
     * @param array{name: mixed, title?: mixed} $row
     */
    private function choice(array $row, string $locale): OptionMetadata
    {
        $choice = new OptionMetadata();
        $choice->setName((string) $row['name']);
        if (isset($row['title'])) {
            $choice->setTitle($this->translator->trans((string) $row['title'], [], 'admin', $locale), $locale);
        }

        return $choice;
    }
}
