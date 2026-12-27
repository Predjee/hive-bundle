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
use Yiggle\Hive\Catalog\Application\Set\SetFields;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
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
            ...$this->extensions->sections($locale),
            new SearchEngineSection($this->translator)->in($locale),
            $this->advancedSection($locale),
        ];
        foreach ($items as $item) {
            $form->addItem($item);
        }
        $form->setSchema($this->schema->getMetadata(array_values($form->getItems())));

        return $form;
    }

    /**
     * What it is called first, then what identifies it, then one section per tab.
     *
     * @param list<string> $missing codes of required properties without a value in the locale, marked as such
     *
     * @return list<FieldMetadata|SectionMetadata>
     */
    private function productItems(ProductType $type, string $locale, array $missing): array
    {
        $name = [];
        $sections = [];
        foreach ($this->links($type, $type->productLevel()) as $link) {
            $attribute = $link->getAttribute();
            $code = $attribute->getCode()->value;
            $fields = $this->properties->fields($attribute, $locale, \in_array($code, $missing, true) ? $this->trans('missing', $locale) : null);
            if ($code === Attribute::NAME) {
                $name = $fields;

                continue;
            }
            $section = $sections[$attribute->getGroup()->getId()] ??= self::groupSection($attribute->getGroup(), $locale);
            foreach ($fields as $field) {
                $section->addItem($field);
            }
        }

        return [...$name, ...$this->identity($type, $locale), ...array_values($sections)];
    }

    private static function groupSection(AttributeGroup $group, string $locale): SectionMetadata
    {
        $section = new SectionMetadata($group->getCode()->value);
        $section->setLabel($group->getLabels()->in($locale) ?? $group->getLabels()->first(), $locale);

        return $section;
    }

    private function advancedSection(string $locale): SectionMetadata
    {
        $advanced = new SectionMetadata('advanced');
        $advanced->setLabel($this->trans('advanced', $locale), $locale);
        // Only another system fills it in, so a site that keeps its own products never sees it.
        $advanced->setVisibleCondition('!!externalId');
        $external = $this->field('externalId', 'text_line', 'external_id', $locale, 12);
        $external->setDisabledCondition('true');
        $advanced->addItem($external);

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
            ...($variants ? self::withoutSets($this->extensions->itemFields($locale)) : $this->extensions->itemFields($locale)),
            $this->field('categories', CatalogAdminKeys::CATEGORY_PICKER, 'categories', $locale, 12),
        ];
    }

    /**
     * What is in a set belongs to what is sold, so to the variants, and takes more room than a cell of their table.
     *
     * @param list<FieldMetadata> $fields
     *
     * @return list<FieldMetadata>
     */
    private static function withoutSets(array $fields): array
    {
        return array_values(array_filter($fields, static fn (FieldMetadata $field): bool => $field->getName() !== SetFields::PARTS));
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
        $variants->addOption(self::fieldNames('columns', array_map(static fn (FieldMetadata $field): string => $field->getName(), self::withoutSets($added))));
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
