<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Product;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadataVisitorInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;

/**
 * Takes the stock fields off the product page when another system counts.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_admin.form_metadata_visitor')]
final readonly class UncountedStockVisitor implements FormMetadataVisitorInterface
{
    private const string STOCK = 'stock';

    public function __construct(
        #[Autowire(param: 'yiggle_hive.catalog.count_stock')]
        private bool $counted,
    ) {
    }

    #[\Override]
    public function visitFormMetadata(FormMetadata $formMetadata, string $locale, array $metadataOptions = []): void
    {
        if ($this->counted || $formMetadata->getKey() !== CatalogAdminKeys::FORM_PRODUCT) {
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
