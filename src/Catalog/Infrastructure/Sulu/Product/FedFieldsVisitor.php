<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Product;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadataVisitorInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Domain\Model\ProductOrigin;
use Yiggle\Hive\Catalog\Domain\Repository\ItemFeedRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * A field another system keeps up to date, such as the stock, can be read and not typed in; it says where to change it.
 * The writers hold the same rule.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_admin.form_metadata_visitor')]
final readonly class FedFieldsVisitor implements FormMetadataVisitorInterface
{
    public function __construct(
        private ItemFeedRepositoryInterface $feeds,
        private ProductRepositoryInterface $products,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function visitFormMetadata(FormMetadata $formMetadata, string $locale, array $metadataOptions = []): void
    {
        $id = $metadataOptions['id'] ?? null;
        $sources = $formMetadata->getKey() === CatalogAdminKeys::FORM_PRODUCT && \is_string($id) ? $this->feeds->ofProduct($id) : [];
        if ($sources === []) {
            return;
        }
        // A product's own price is what its variants fall back on, and stays the editors'.
        $hasVariants = $this->products->get((string) $id)?->getProductType()->hasVariants() ?? false;
        foreach (FormFields::in($formMetadata->getItems()) as $field) {
            match (true) {
                $hasVariants && $field->getName() === ProductOrigin::VARIANTS => $this->lockVariants($field, $sources, $locale),
                $hasVariants => null,
                default => $this->lock($field, $sources, $locale),
            };
        }
    }

    /**
     * @param array<string, string> $sources
     */
    private function lockVariants(FieldMetadata $variants, array $sources, string $locale): void
    {
        foreach ($variants->getTypes() as $block) {
            foreach (FormFields::in($block->getItems()) as $field) {
                $this->lock($field, $sources, $locale);
            }
        }
        // The table has no room for a sentence per field.
        $this->explain($variants, 'fed', implode(', ', array_unique($sources)), $locale);
    }

    /**
     * @param array<string, string> $sources by field
     */
    private function lock(FieldMetadata $field, array $sources, string $locale): void
    {
        if (isset($sources[$field->getName()])) {
            $field->setDisabledCondition('true');
            $this->explain($field, 'field', $sources[$field->getName()], $locale);
        }
    }

    private function explain(FieldMetadata $field, string $key, string $source, string $locale): void
    {
        $field->setDescription($this->translator->trans('yiggle_hive.catalog.sync.' . $key, [
            '{source}' => $source,
        ], 'admin', $locale), $locale);
    }
}
