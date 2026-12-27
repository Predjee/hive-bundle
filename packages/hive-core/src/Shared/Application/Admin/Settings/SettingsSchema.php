<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Built from the same screens as Sulu's form metadata. A screen is a Sulu form key: a form tab
 * (`hive_form_settings`) or an admin form (`hive_shop_settings_details`).
 *
 * @phpstan-type Field array{name: string, type: string, label: string|null, help: string|null, width: int, required: bool, visibleCondition: string|null, disabledCondition: string|null, defaultType: string|null, options: array<string, mixed>, blockTypes: list<array{name: string, title: string|null, fields: list<array<string, mixed>>}>}
 * @phpstan-type Section array{key: string|null, name: string|null, title: string|null, help: string|null, width: int, technical: bool, fields: list<Field>}
 * @internal
 */
final readonly class SettingsSchema
{
    private const string DOMAIN = 'admin';

    /**
     * @param iterable<SettingsScreenInterface> $screens
     */
    public function __construct(
        #[AutowireIterator(SettingsScreenInterface::class)]
        private iterable $screens,
        private TranslatorInterface $translator,
        // Sulu's own, so choices from a service are read exactly as Sulu's form metadata reads them.
        #[Autowire(service: 'sulu_admin.expression_language')]
        private ExpressionLanguage $expressions,
    ) {
    }

    /**
     * @return array{screen: string, sections: list<Section>}|null null for an unknown screen
     *
     * @throws SettingsScreenDenied
     */
    public function of(string $screen, string $locale): ?array
    {
        foreach ($this->screens as $source) {
            $layout = $source->visibleLayout($screen);
            if ($layout !== null) {
                return [
                    'screen' => $screen,
                    'sections' => $this->sections($layout, $locale),
                ];
            }
        }

        return null;
    }

    /**
     * Loose fields go into an untitled section, in their place.
     *
     * @return list<Section>
     */
    private function sections(SettingsScreen $layout, string $locale): array
    {
        $result = [];
        $loose = [];
        foreach ($layout->items as $item) {
            if ($item instanceof SettingsField) {
                $loose[] = $this->field($item, $locale);

                continue;
            }
            if ($loose !== []) {
                $result[] = self::untitled($loose);
                $loose = [];
            }
            $result[] = $this->section($item->section, $item->key, $locale);
        }
        if ($loose !== []) {
            $result[] = self::untitled($loose);
        }

        return $result;
    }

    /**
     * @return Section
     */
    private function section(SettingsSectionBuilder $builder, string $key, string $locale): array
    {
        return [
            'key' => $key,
            'name' => $builder->name(),
            'title' => $this->trans($builder->titleKey(), $locale),
            'help' => $this->trans($builder->helpKey(), $locale),
            'width' => $builder->width(),
            'technical' => $builder->isTechnical(),
            'fields' => array_map(fn (SettingsField $field): array => self::within($builder->visibleCondition(), $this->field($field, $locale)), $builder->fields()),
        ];
    }

    /**
     * A field shows only while its section shows; the document hides a section whose fields are all hidden.
     *
     * @param Field $field
     *
     * @return Field
     */
    private static function within(?string $sectionCondition, array $field): array
    {
        if ($sectionCondition === null) {
            return $field;
        }
        $own = $field['visibleCondition'];
        $field['visibleCondition'] = $own === null ? $sectionCondition : '(' . $sectionCondition . ') && (' . $own . ')';

        return $field;
    }

    /**
     * @param list<Field> $fields
     *
     * @return Section
     */
    private static function untitled(array $fields): array
    {
        return [
            'key' => null,
            'name' => null,
            'title' => null,
            'help' => null,
            'width' => 12,
            'technical' => false,
            'fields' => $fields,
        ];
    }

    /**
     * @return Field
     */
    private function field(SettingsField $field, string $locale): array
    {
        $options = [];
        foreach ($field->options() as $option) {
            $options[$option->name] = $this->option($option, $locale);
        }

        return [
            'name' => $field->name(),
            'type' => $field->type(),
            'label' => $this->trans($field->label(), $locale),
            'help' => $this->trans($field->helpText(), $locale),
            'width' => $field->width(),
            'required' => $field->isRequired(),
            'visibleCondition' => $field->visibleCondition(),
            'disabledCondition' => $field->disabledCondition(),
            'defaultType' => $field->defaultType(),
            'options' => $options,
            'blockTypes' => array_map(fn (SettingsBlockType $type): array => [
                'name' => $type->name(),
                'title' => $this->trans($type->title(), $locale),
                'fields' => array_map(fn (SettingsField $child): array => $this->field($child, $locale), $type->fields()),
            ], $field->blockTypes()),
        ];
    }

    private function option(SettingsFieldOption $option, string $locale): mixed
    {
        return match ($option->type) {
            SettingsFieldOption::EXPRESSION => $this->expressions->evaluate((string) $option->value, [
                'locale' => $locale,
            ]),
            SettingsFieldOption::COLLECTION => array_map(fn (array $entry): array => [
                'name' => $entry['name'],
                'value' => $entry['value'],
                'title' => $this->trans($entry['title'], $locale),
            ], $option->entries),
            SettingsFieldOption::TRANSLATED => $this->trans((string) $option->value, $locale),
            default => $option->value,
        };
    }

    private function trans(?string $key, string $locale): ?string
    {
        return $key === null ? null : $this->translator->trans($key, [], self::DOMAIN, $locale);
    }
}
