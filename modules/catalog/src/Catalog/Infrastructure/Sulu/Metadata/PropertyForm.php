<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\AttributeFormData;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeTypeInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\Model\FilterDisplay;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsBlockType;

/**
 * A property: its kind is picked by the word editors know, and only the settings, choices and switches that kind
 * supports are shown.
 *
 * @internal
 */
final readonly class PropertyForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.catalog.setup.';

    /**
     * What most properties are comes first; a kind of your own goes last.
     */
    private const array ORDER = ['text', 'long_text', 'rich_text', 'choice', 'choices', 'yes_no', 'whole_number', 'decimal', 'measurement', 'range', 'date', 'media', 'link', 'page', 'product'];

    public function __construct(
        private AttributeTypeRegistry $types,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_PROPERTIES;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $types = $this->types->all();
        uksort($types, static fn (string $a, string $b): int => self::placeOf($a) <=> self::placeOf($b));
        $form->text('label', self::LABEL . 'property_label')->required()->colspan(6);
        $form->singleSelect('type', self::LABEL . 'kind')->required()->colspan(6)
            ->choices(array_map(static fn (AttributeTypeInterface $type): string => $type->labelKey(), $types))
            ->disabledIf('fixedKind == true');
        $form->textArea('help', self::LABEL . 'help');
        $form->singleSelect('group', self::LABEL . 'tab')->colspan(6)->choicesFrom(TabValuesProvider::class);
        $form->switch('translatable', self::LABEL . 'translatable')->colspan(6)->help(self::LABEL . 'translatable_info')
            ->disabledIf('fixedKind == true');
        $form->switch('uniqueValues', self::LABEL . 'unique')->colspan(6)->help(self::LABEL . 'unique_info')
            ->visibleIf(self::typeIn(array_filter($types, static fn (AttributeTypeInterface $type): bool => $type->canBeUnique())));
        $form->switch('shownToVisitors', self::LABEL . 'shown')->colspan(6)->help(self::LABEL . 'shown_info')->defaultValue(true);
        $form->switch('filterable', self::LABEL . 'filterable')->colspan(6)->help(self::LABEL . 'filterable_info')
            ->visibleIf(self::typeIn(array_filter($types, static fn (AttributeTypeInterface $type): bool => $type->filterKind(AttributeSettings::none()) !== FilterKind::None)));
        $form->singleSelect('filterDisplay', self::LABEL . 'filter_display')->colspan(6)->help(self::LABEL . 'filter_display_info')
            ->choices(array_combine(array_map(static fn (FilterDisplay $display): string => $display->value, FilterDisplay::cases()), array_map(static fn (FilterDisplay $display): string => $display->labelKey(), FilterDisplay::cases())))
            ->visibleIf('filterable == true && (' . self::typeIn(array_filter($types, static fn (AttributeTypeInterface $type): bool => $type->filterKind(AttributeSettings::none()) === FilterKind::Range)) . ')');
        $form->blocks('choices', self::LABEL . 'choices')
            ->visibleIf(self::typeIn(array_filter($types, static fn (AttributeTypeInterface $type): bool => $type->usesChoices())))
            ->blockType(AttributeFormData::CHOICE_BLOCK, self::LABEL . 'choice', static function (SettingsBlockType $block): void {
                $block->text('label', self::LABEL . 'choice_label')->required();
                $block->text('code', self::LABEL . 'code')->hidden();
            });
        TypeSettingsFields::add($form, $types);
        AdvancedFields::add($form);
    }

    /**
     * @param array<string, AttributeTypeInterface> $types by key
     */
    public static function typeIn(array $types): string
    {
        if ($types === []) {
            return 'false';
        }

        return implode(' || ', array_map(static fn (string $key): string => \sprintf("type == '%s'", $key), array_keys($types)));
    }

    private static function placeOf(string $kind): int
    {
        $place = array_search($kind, self::ORDER, true);

        return $place === false ? \count(self::ORDER) : $place;
    }
}
