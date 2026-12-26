<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Metadata;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\TagMetadata;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsBlockType;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsConditions;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsField;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsFieldOption;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsScreen;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsScreenSection;

/**
 * The only place that turns a settings screen into Sulu form metadata. The metadata stays the same for everyone,
 * because Sulu caches it; the admin disables and hides by the lists of SettingsConditions.
 *
 * @internal
 */
final readonly class SettingsMetadataFactory
{
    private const string DOMAIN = 'admin';

    /**
     * What Sulu shows of a closed block.
     */
    private const string PREVIEW_TAG = 'sulu.block_preview';

    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * The loader adds the schema, because only Sulu's schema provider knows the field types.
     */
    public function screen(SettingsScreen $screen, string $locale): FormMetadata
    {
        $form = new FormMetadata();
        $form->setKey($screen->key);
        foreach ($screen->items as $item) {
            $form->addItem($item instanceof SettingsScreenSection ? $this->section($item, $locale) : $this->field($item, $locale));
        }

        return $form;
    }

    private function section(SettingsScreenSection $item, string $locale): SectionMetadata
    {
        $builder = $item->section;
        $section = new SectionMetadata($builder->name());
        $section->setColSpan($builder->width());
        $visible = self::allOf([$item->guarded ? SettingsConditions::visibleFor($item->key) : null, $builder->visibleCondition()]);
        if ($visible !== null) {
            $section->setVisibleCondition($visible);
        }
        if ($builder->titleKey() !== null) {
            $section->setLabel($this->trans($builder->titleKey(), $locale), $locale);
        }
        if ($builder->helpKey() !== null) {
            $section->setDescription($this->trans($builder->helpKey(), $locale), $locale);
        }
        foreach ($builder->fields() as $field) {
            $metadata = $this->field($field, $locale);
            if ($item->guarded) {
                $metadata->setDisabledCondition(SettingsConditions::disabledFor($item->key, $field->disabledCondition()));
            }
            $section->addItem($metadata);
        }

        return $section;
    }

    private function field(SettingsField $field, string $locale): FieldMetadata
    {
        $metadata = new FieldMetadata($field->name());
        $metadata->setType($field->type());
        $metadata->setColSpan($field->width());
        $metadata->setRequired($field->isRequired());
        $metadata->setVisibleCondition($field->visibleCondition());
        $metadata->setDisabledCondition($field->disabledCondition());
        $metadata->setDefaultType($field->defaultType());
        if ($field->label() !== null) {
            $metadata->setLabel($this->trans($field->label(), $locale), $locale);
        }
        if ($field->helpText() !== null) {
            $metadata->setDescription($this->trans($field->helpText(), $locale), $locale);
        }

        foreach ($field->options() as $option) {
            $metadata->addOption($this->option($option, $locale));
        }

        foreach ($field->blockTypes() as $blockType) {
            $metadata->addType($this->blockType($blockType, $locale));
        }

        return $metadata;
    }

    private function blockType(SettingsBlockType $blockType, string $locale): FormMetadata
    {
        $type = new FormMetadata();
        $type->setKey($blockType->name());
        if ($blockType->title() !== null) {
            $type->setTitle($this->trans($blockType->title(), $locale), $locale);
        }
        foreach ($blockType->fields() as $child) {
            $metadata = $this->field($child, $locale);
            if ($blockType->shows($child)) {
                $tag = new TagMetadata();
                $tag->setName(self::PREVIEW_TAG);
                $metadata->addTag($tag);
            }
            $type->addItem($metadata);
        }

        return $type;
    }

    private function option(SettingsFieldOption $option, string $locale): OptionMetadata
    {
        $metadata = new OptionMetadata();
        $metadata->setName($option->name);
        $metadata->setType($option->type);
        if ($option->type === SettingsFieldOption::TRANSLATED) {
            $metadata->setType(SettingsFieldOption::STRING);
            $metadata->setTitle($this->trans((string) $option->value, $locale), $locale);

            return $metadata;
        }

        if ($option->type !== SettingsFieldOption::COLLECTION) {
            $metadata->setValue($option->value);

            return $metadata;
        }

        foreach ($option->entries as $entry) {
            $value = new OptionMetadata();
            $value->setName($entry['name']);
            $value->setValue($entry['value']);
            if ($entry['title'] !== null) {
                $value->setTitle($this->trans($entry['title'], $locale), $locale);
            }
            $metadata->addValueOption($value);
        }

        return $metadata;
    }

    private function trans(string $key, string $locale): string
    {
        return $this->translator->trans($key, [], self::DOMAIN, $locale);
    }

    /**
     * @param list<string|null> $conditions
     */
    private static function allOf(array $conditions): ?string
    {
        $set = array_values(array_filter($conditions, static fn (?string $condition): bool => $condition !== null));

        return match (\count($set)) {
            0 => null,
            1 => $set[0],
            default => implode(' && ', array_map(static fn (string $condition): string => '(' . $condition . ')', $set)),
        };
    }
}
