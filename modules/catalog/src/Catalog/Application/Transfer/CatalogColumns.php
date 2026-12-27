<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductExtensions;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Stock\StockUse;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * The columns the catalogue's setup gives: the identity columns, what other slices add, then every property, a column per part of its value
 * and per site language when it is translated. A new property is a new column without any configuration.
 *
 * @internal
 */
final readonly class CatalogColumns
{
    /**
     * The search engine texts of a product, a column per language: column key => the product form's field.
     */
    private const array SEARCH = [
        'seo_title' => 'seoTitle',
        'seo_description' => 'seoDescription',
    ];

    private const string OWN = 'property.';

    public function __construct(
        private AttributeRepositoryInterface $attributes,
        private AttributeTypeRegistry $types,
        private ContentLocalesInterface $locales,
        private TranslatorInterface $translator,
        private ProductExtensions $extensions,
        private StockUse $stock = new StockUse(),
    ) {
    }

    /**
     * @param list<string>|null $locales the languages of translated values; every site language by default
     *
     * @return array<string, TransferColumn> by key, in order
     */
    public function all(string $userLocale, ?array $locales = null): array
    {
        $columns = [];
        foreach (array_diff(TransferColumn::IDENTITY, $this->stock->entered ? [] : [TransferColumn::STOCK]) as $key) {
            $columns[$key] = new TransferColumn($key, $this->translator->trans('yiggle_hive.catalog.transfer.column.' . $key, [], 'admin', $userLocale));
        }
        $locales = array_values(array_intersect($this->locales->all(), $locales ?? $this->locales->all()));
        foreach ($this->extensions->columns() as $key => $field) {
            $columns[$key] ??= new TransferColumn($key, $this->translator->trans($field->label, [], 'admin', $userLocale), field: $field->name);
        }
        $columns += $this->searchColumns($userLocale, $locales);
        foreach ($this->attributes->all() as $attribute) {
            if (! $this->types->has($attribute->getType())) {
                continue;
            }
            $columns = self::withProperty($columns, $this->propertyColumns($attribute, $userLocale, $locales));
        }

        return $columns;
    }

    /**
     * A property whose code is another column's name, such as `price` with the shop on, gets `property.` before it.
     *
     * @param array<string, TransferColumn> $columns
     * @param list<TransferColumn>          $added
     *
     * @return array<string, TransferColumn>
     */
    private static function withProperty(array $columns, array $added): array
    {
        foreach ($added as $column) {
            $key = isset($columns[$column->key]) ? self::OWN . $column->key : $column->key;
            $columns[$key] = new TransferColumn($key, $column->label, $column->property, $column->field, $column->locale, $column->shape);
        }

        return $columns;
    }

    /**
     * @param list<string> $locales
     *
     * @return array<string, TransferColumn>
     */
    private function searchColumns(string $userLocale, array $locales): array
    {
        $columns = [];
        foreach (self::SEARCH as $key => $field) {
            $label = $this->translator->trans('yiggle_hive.catalog.transfer.column.' . $key, [], 'admin', $userLocale);
            foreach ($locales as $locale) {
                $columns[$key . '@' . $locale] = new TransferColumn($key . '@' . $locale, $label . ' (' . strtoupper($locale) . ')', field: $field, locale: $locale);
            }
        }

        return $columns;
    }

    /**
     * @param list<string> $locales
     *
     * @return list<TransferColumn>
     */
    private function propertyColumns(Attribute $attribute, string $userLocale, array $locales): array
    {
        $parts = $this->types->get($attribute->getType())->valueProperty($attribute->getSettings())['parts'] ?? null;
        $template = new TransferColumn(
            $attribute->getCode()->value,
            $attribute->getLabels()->in($userLocale) ?? $attribute->getLabels()->first(),
            $attribute->getCode()->value,
            shape: $this->shape($attribute),
        );
        $columns = [];
        foreach ($attribute->isTranslatable() ? $locales : [null] as $locale) {
            foreach (\is_array($parts) ? array_map(strval(...), array_keys($parts)) : [null] as $part) {
                $columns[] = self::column($template, $part, $locale);
            }
        }

        return $columns;
    }

    private function shape(Attribute $attribute): CellShape
    {
        $type = $this->types->get($attribute->getType());
        $settings = $attribute->getSettings();

        return new CellShape(
            self::choices($attribute),
            $type->multiple($settings),
            $type->valueParts($settings)[0]->kind === StorageKind::Boolean,
            $attribute->getType() === ProductView::LINKED ? $settings->string('targets', 'products') : null,
            $type->usesChoices(),
        );
    }

    private static function column(TransferColumn $template, ?string $part, ?string $locale): TransferColumn
    {
        $code = (string) $template->property;

        return new TransferColumn(
            $code . ($part === null ? '' : '.' . $part) . ($locale === null ? '' : '@' . $locale),
            $template->label . ($part === null ? '' : ' – ' . $part) . ($locale === null ? '' : ' (' . strtoupper($locale) . ')'),
            $code,
            ProductFormData::field($code, $part),
            $locale,
            $template->shape,
        );
    }

    /**
     * @return array<string, string> choice id => code
     */
    private static function choices(Attribute $attribute): array
    {
        $choices = [];
        foreach ($attribute->getChoices() as $choice) {
            $choices[$choice->getId()] = $choice->getCode();
        }

        return $choices;
    }
}
