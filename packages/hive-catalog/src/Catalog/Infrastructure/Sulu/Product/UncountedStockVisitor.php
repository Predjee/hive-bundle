<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Product;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadataVisitorInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Stock\StockUse;

/**
 * Takes the stock fields off the product page when another system counts, or nothing is sold.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_admin.form_metadata_visitor')]
final readonly class UncountedStockVisitor implements FormMetadataVisitorInterface
{
    private const string STOCK = 'stock';

    public function __construct(
        private StockUse $stock,
    ) {
    }

    #[\Override]
    public function visitFormMetadata(FormMetadata $formMetadata, string $locale, array $metadataOptions = []): void
    {
        if ($this->stock->entered || $formMetadata->getKey() !== CatalogAdminKeys::FORM_PRODUCT) {
            return;
        }
        foreach (FormFields::in($formMetadata->getItems()) as $field) {
            $variantFields = array_merge([], ...array_values(array_map(static fn (FormMetadata $block): array => array_values($block->getItems()), $field->getTypes())));
            foreach ([$field, ...$variantFields] as $candidate) {
                if ($candidate->getName() === self::STOCK) {
                    $candidate->setVisibleCondition('false');
                }
            }
        }
    }
}
