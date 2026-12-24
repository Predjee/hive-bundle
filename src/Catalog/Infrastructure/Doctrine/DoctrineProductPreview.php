<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Product\ProductWriter;
use Yiggle\Hive\Catalog\Application\View\ProductPreviewInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewBuilder;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Applies the form to the product in memory, inside a transaction that is always rolled back and never flushed, and
 * forgets every entity afterwards, so no row, event, message or route comes from a preview. Input the save would refuse
 * shows the product as it is stored.
 *
 * @internal
 */
final readonly class DoctrineProductPreview implements ProductPreviewInterface
{
    private const array NOT_INPUT = ['id', 'productType'];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductRepositoryInterface $products,
        private ProductWriter $writer,
        private ProductViewBuilder $views,
    ) {
    }

    #[\Override]
    public function view(string $productId, array $form, string $locale): ?ProductView
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        try {
            $product = $this->products->get($productId);
            if ($product === null) {
                return null;
            }
            try {
                if ($form !== []) {
                    $this->writer->apply($product, ProductChange::of(ProductFormData::saved(array_diff_key($form, array_flip(self::NOT_INPUT))), $locale));
                }
            } catch (CatalogRuleViolation|InvalidAttributeInput) {
                $this->entityManager->clear();
                $product = $this->products->get($productId) ?? $product;
            }

            return $this->views->build($product, null, $locale);
        } finally {
            $connection->rollBack();
            $this->entityManager->clear();
        }
    }
}
