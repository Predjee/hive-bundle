<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Product;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadataVisitorInterface;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\ItemMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductOrigin;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * On a product that comes from another system: what that system fills in cannot be typed in, and says where to change
 * it. The writers hold the same rule.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_admin.form_metadata_visitor')]
final readonly class SourcedFieldsVisitor implements FormMetadataVisitorInterface
{
    private const string LABEL = 'yiggle_hive.catalog.sync.';

    private const string MAKER = 'variantMaker';

    /**
     * What the source's list of variants decides, on the page and in each variant.
     */
    private const array OF_VARIANTS = [self::MAKER, 'sku', 'enabled'];

    public function __construct(
        private ProductRepositoryInterface $products,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function visitFormMetadata(FormMetadata $formMetadata, string $locale, array $metadataOptions = []): void
    {
        $id = $metadataOptions['id'] ?? null;
        $product = $formMetadata->getKey() === CatalogAdminKeys::FORM_PRODUCT && \is_string($id) ? $this->products->get($id) : null;
        if ($product === null || $product->getOrigin()->source === null) {
            return;
        }
        foreach (self::fields($formMetadata->getItems()) as $field) {
            $this->mark($field, $product, $locale);
        }
    }

    private function mark(FieldMetadata $field, Product $product, string $locale): void
    {
        $origin = $product->getOrigin();
        if (self::isOwned($origin, $field->getName())) {
            $this->lock($field, $origin, $locale);
        }
        if ($field->getName() === ProductOrigin::VARIANTS && $origin->owns(ProductOrigin::VARIANTS)) {
            $this->lockVariants($field, $product, $locale);
        }
        if ($field->getName() === ProductOrigin::ENABLED && $origin->gone) {
            $this->explain($field, 'gone', $origin, $locale);
        }
    }

    /**
     * Its variants cannot be added, removed or named here; the editors' own properties of them can be filled in.
     */
    private function lockVariants(FieldMetadata $variants, Product $product, string $locale): void
    {
        $count = \count($product->getVariants());
        $variants->setMinOccurs($count);
        $variants->setMaxOccurs($count);
        $this->explain($variants, 'variants', $product->getOrigin(), $locale);
        foreach ($variants->getTypes() as $block) {
            foreach (self::fields($block->getItems()) as $field) {
                if (\in_array($field->getName(), self::OF_VARIANTS, true) || self::isOwned($product->getOrigin(), $field->getName())) {
                    $this->lock($field, $product->getOrigin(), $locale);
                }
            }
        }
    }

    private static function isOwned(ProductOrigin $origin, string $field): bool
    {
        $code = ProductFormData::codeOf($field);

        return match (true) {
            $code !== null => $origin->ownsProperty($code),
            $field === 'externalId' => true,
            $field === self::MAKER => $origin->owns(ProductOrigin::VARIANTS),
            $field === ProductOrigin::VARIANTS => false,
            default => $origin->owns($field),
        };
    }

    private function lock(FieldMetadata $field, ProductOrigin $origin, string $locale): void
    {
        $field->setDisabledCondition('true');
        // Nothing is left to make, so its heading would stand alone.
        $field->setVisibleCondition($field->getName() === self::MAKER ? 'false' : $field->getVisibleCondition());
        $this->explain($field, 'field', $origin, $locale);
    }

    private function explain(FieldMetadata $field, string $key, ProductOrigin $origin, string $locale): void
    {
        $field->setDescription($this->translator->trans(self::LABEL . $key, [
            '{source}' => (string) $origin->source,
        ], 'admin', $locale), $locale);
    }

    /**
     * @param array<ItemMetadata> $items
     *
     * @return iterable<FieldMetadata>
     */
    private static function fields(array $items): iterable
    {
        foreach ($items as $item) {
            if ($item instanceof SectionMetadata) {
                yield from self::fields($item->getItems());
            }
            if ($item instanceof FieldMetadata) {
                yield $item;
            }
        }
    }
}
