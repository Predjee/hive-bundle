<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Product;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadataLoaderInterface;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SchemaMetadataProvider;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Application\Product\CompletenessCalculator;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\ProductLevel;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * The product's one page, built from its type: one section per property tab, the variants with the maker of them when
 * the type has variants, and a section per extension another slice adds. Sulu passes the product's id from the route.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_admin.form_metadata_loader')]
final readonly class ProductFormMetadataLoader implements FormMetadataLoaderInterface
{
    private const string LABEL = 'yiggle_hive.catalog.product.';

    /**
     * Name, field type, label, help and width of the fields in *Search engines*.
     */
    private const array SEARCH_FIELDS = [
        ['seoTitle', 'text_line', 'yiggle_hive.catalog.search.title', 'yiggle_hive.catalog.search.title_info', 12],
        ['seoDescription', 'text_area', 'yiggle_hive.catalog.search.description', 'yiggle_hive.catalog.search.description_info', 12],
        ['seoSlug', 'text_line', 'yiggle_hive.catalog.search.slug', 'yiggle_hive.catalog.search.slug_info', 6],
        ['seoNoIndex', 'checkbox', 'yiggle_hive.catalog.search.no_index', 'yiggle_hive.catalog.search.no_index_info', 3],
        ['seoHideInSitemap', 'checkbox', 'yiggle_hive.catalog.search.hide_in_sitemap', 'yiggle_hive.catalog.search.hide_in_sitemap_info', 3],
    ];

    public function __construct(
        private ProductRepositoryInterface $products,
        private PropertyFieldMetadata $properties,
        private TranslatorInterface $translator,
        #[Autowire(service: 'sulu_admin.schema_metadata_provider')]
        private SchemaMetadataProvider $schema,
        private CompletenessCalculator $completeness,
        private ProductExtensionSections $extensions,
    ) {
    }

    #[\Override]
    public function getMetadata(string $key, string $locale, array $metadataOptions = []): ?FormMetadata
    {
        if ($key !== CatalogAdminKeys::FORM_PRODUCT) {
            return null;
        }
        $id = $metadataOptions['id'] ?? null;
        $product = \is_string($id) ? $this->products->get($id) : null;
        if ($product === null) {
            return null;
        }
        $form = new FormMetadata();
        $form->setKey($key);
        $items = [
            ...$this->productItems($product->getProductType(), $locale, $this->completeness->missing($product, null, $locale)),
            ...($product->getProductType()->hasVariants() ? [$this->variantsSection($product->getProductType(), $locale)] : []),
            $this->searchSection($locale),
            $this->advancedSection($locale),
            ...$this->extensions->sections($locale),
        ];
        foreach ($items as $item) {
            $form->addItem($item);
        }
        $form->setSchema($this->schema->getMetadata(array_values($form->getItems())));

        return $form;
    }

    /**
     * @param list<string> $missing codes of required properties without a value in the locale, marked as such
     *
     * @return list<FieldMetadata|SectionMetadata>
     */
    private function productItems(ProductType $type, string $locale, array $missing): array
    {
        $sections = [];
        foreach ($this->links($type, $type->productLevel()) as $link) {
            $group = $link->getAttribute()->getGroup();
            if (! isset($sections[$group->getId()])) {
                $sections[$group->getId()] = new SectionMetadata($group->getCode()->value);
                $sections[$group->getId()]->setLabel($group->getLabels()->in($locale) ?? $group->getLabels()->first(), $locale);
            }
            $help = \in_array($link->getAttribute()->getCode()->value, $missing, true) ? $this->trans('missing', $locale) : null;
            foreach ($this->properties->fields($link->getAttribute(), $locale, $help) as $field) {
                $sections[$group->getId()]->addItem($field);
            }
        }
        return [...$this->identity($type, $locale), ...array_values($sections)];
    }

    private function advancedSection(string $locale): SectionMetadata
    {
        $advanced = new SectionMetadata('advanced');
        $advanced->setLabel($this->trans('advanced', $locale), $locale);
        $advanced->addItem($this->field('externalId', 'text_line', 'external_id', $locale, 12));

        return $advanced;
    }

    /**
     * Its number, its stock when it has no variants, whether it is active, and its categories.
     *
     * @return list<FieldMetadata>
     */
    private function identity(ProductType $type, string $locale): array
    {
        $variants = $type->hasVariants();

        return [
            $this->field('sku', 'text_line', $variants ? 'model_number' : 'sku', $locale, 6),
            ...($variants ? [] : [$this->stock($locale)]),
            $this->field('enabled', 'checkbox', 'enabled', $locale, $variants ? 6 : 3),
            ...$this->extensions->itemFields($locale),
            $this->field('categories', CatalogAdminKeys::CATEGORY_PICKER, 'categories', $locale, 12),
        ];
    }

    /**
     * Its search engine texts in this language, with the result they give.
     */
    private function searchSection(string $locale): SectionMetadata
    {
        $section = new SectionMetadata('search');
        $section->setLabel($this->translator->trans('yiggle_hive.catalog.search.section', [], 'admin', $locale), $locale);
        $snippet = $this->field('searchSnippet', CatalogAdminKeys::SEARCH_SNIPPET, 'name', $locale, 12);
        $snippet->setLabel('', $locale);
        foreach ([
            'title_field' => ProductFormData::field(Attribute::NAME),
            'description_field' => ProductFormData::field('description'),
        ] as $name => $value) {
            $option = new OptionMetadata();
            $option->setName($name);
            $option->setValue($value);
            $snippet->addOption($option);
        }
        $section->addItem($snippet);
        foreach (self::SEARCH_FIELDS as [$name, $type, $label, $help, $colSpan]) {
            $field = $this->field($name, $type, 'name', $locale, $colSpan);
            $field->setLabel($this->translator->trans($label, [], 'admin', $locale), $locale);
            $field->setDescription($this->translator->trans($help, [], 'admin', $locale), $locale);
            $section->addItem($field);
        }

        return $section;
    }

    /**
     * Making variants from the axis values, then every variant to fill in.
     */
    private function variantsSection(ProductType $type, string $locale): SectionMetadata
    {
        $section = new SectionMetadata('variants');
        $section->setLabel($this->trans('variants', $locale), $locale);
        $section->addItem($this->field('variantMaker', CatalogAdminKeys::VARIANT_MAKER, 'make_variants', $locale, 12));
        $section->addItem($this->variants($type, $locale));

        return $section;
    }

    private function variants(ProductType $type, string $locale): FieldMetadata
    {
        $added = $this->extensions->itemFields($locale, $this->trans('from_product_when_empty', $locale));
        $variants = new FieldMetadata('variants');
        $variants->setType(CatalogAdminKeys::VARIANT_TABLE);
        $variants->setLabel($this->trans('variants', $locale), $locale);
        $variants->setDefaultType(CatalogAdminKeys::VARIANT_BLOCK);
        $variants->addType($this->variantBlock($type, $added, $locale));
        $variants->addOption(self::fieldNames('axes', array_map(static fn (ProductTypeAttribute $axis): string => ProductFormData::field($axis->getAttribute()->getCode()->value), $type->getAxes())));
        $variants->addOption(self::fieldNames('columns', array_map(static fn (FieldMetadata $field): string => $field->getName(), $added)));
        $addButton = new OptionMetadata();
        $addButton->setName('add_button_text');
        $addButton->setTitle($this->trans('add_variant', $locale), $locale);
        $variants->addOption($addButton);

        return $variants;
    }

    /**
     * @param list<FieldMetadata> $added fields of other slices
     */
    private function variantBlock(ProductType $type, array $added, string $locale): FormMetadata
    {
        $block = new FormMetadata();
        $block->setKey(CatalogAdminKeys::VARIANT_BLOCK);
        $block->setTitle($this->trans('variant', $locale), $locale);
        $fields = [
            $this->field('sku', 'text_line', 'sku', $locale, 6),
            $this->stock($locale),
            $this->field('enabled', 'checkbox', 'enabled', $locale, 3),
            ...$added,
        ];
        foreach ($this->links($type, ProductLevel::Variant) as $link) {
            $help = $link->getMode()->inherits() ? $this->trans('from_product_when_empty', $locale) : null;
            array_push($fields, ...$this->properties->fields($link->getAttribute(), $locale, $help));
        }
        array_walk($fields, static fn (FieldMetadata $field) => $block->addItem($field));

        return $block;
    }

    /**
     * Fields the variants' table shows: the values they differ in as `axes`, what other slices add as `columns`.
     *
     * @param array<string> $fields
     */
    private static function fieldNames(string $option, array $fields): OptionMetadata
    {
        $names = new OptionMetadata();
        $names->setName($option);
        $names->setType('collection');
        foreach ($fields as $name) {
            $field = new OptionMetadata();
            $field->setName($name);
            $names->addValueOption($field);
        }

        return $names;
    }

    /**
     * @return list<ProductTypeAttribute> the properties held at this level, tabs in their order
     */
    private function links(ProductType $type, ProductLevel $level): array
    {
        $links = array_values(array_filter($type->getAttributes(), static fn (ProductTypeAttribute $link): bool => $link->getMode()->isSetOn($level)));
        usort($links, static fn (ProductTypeAttribute $a, ProductTypeAttribute $b): int => [$a->getAttribute()->getGroup()->getPosition(), $a->getPosition()] <=> [$b->getAttribute()->getGroup()->getPosition(), $b->getPosition()]);

        return $links;
    }

    /**
     * Empty means not counted, which the help says, so an editor never has to know that the shop reads it.
     */
    private function stock(string $locale): FieldMetadata
    {
        $field = $this->field('stock', 'number', 'stock', $locale, 3);
        $field->setDescription($this->trans('stock_info', $locale), $locale);

        return $field;
    }

    private function field(string $name, string $type, string $label, string $locale, int $colSpan): FieldMetadata
    {
        $field = new FieldMetadata($name);
        $field->setType($type);
        $field->setLabel($this->trans($label, $locale), $locale);
        $field->setColSpan($colSpan);

        return $field;
    }

    private function trans(string $key, string $locale): string
    {
        return $this->translator->trans(self::LABEL . $key, [], 'admin', $locale);
    }
}
