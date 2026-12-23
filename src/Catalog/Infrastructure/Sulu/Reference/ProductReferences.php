<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Reference;

use Sulu\Bundle\ReferenceBundle\Domain\Repository\ReferenceRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged;
use Yiggle\Hive\Catalog\Domain\Model\ValueKey;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\MediaType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\PageType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\ProductReferenceType;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductReferenceRows;

/**
 * Tells Sulu what a changed product uses, so a media item's or page's *References* lists it and Sulu warns before it
 * is deleted.
 *
 * @internal
 */
#[AsMessageHandler]
final readonly class ProductReferences
{
    private const array RESOURCE_KEYS = [
        MediaType::REFERENCE => 'media',
        PageType::REFERENCE => 'pages',
        ProductReferenceType::PRODUCT => CatalogAdminKeys::RESOURCE_KEY_PRODUCTS,
    ];

    public function __construct(
        private ReferenceRepositoryInterface $references,
        private DoctrineProductReferenceRows $rows,
        private ProductRepositoryInterface $products,
        private CatalogActivities $titles,
        private ContentLocalesInterface $locales,
    ) {
    }

    public function __invoke(ProductsChanged $message): void
    {
        foreach ($message->productIds as $id) {
            $this->references->removeBy([
                'referenceResourceKey' => CatalogAdminKeys::RESOURCE_KEY_PRODUCTS,
                'referenceResourceId' => $id,
            ]);
            $this->record($id);
        }
        $this->references->flush();
    }

    private function record(string $productId): void
    {
        $product = $this->products->get($productId);
        if ($product === null) {
            return;
        }
        $title = $this->titles->title($product);
        foreach ($this->rows->of($productId) as $row) {
            $key = self::RESOURCE_KEYS[$row['kind']] ?? null;
            if ($key === null) {
                continue;
            }
            $locale = $row['locale'] === ValueKey::ALL_LOCALES ? $this->locales->all()[0] : $row['locale'];
            $this->references->add($this->references->create($key, $row['id'], CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $productId, $locale, $title, 'admin', $row['property'], [
                'locale' => $locale,
                'id' => $productId,
            ]));
        }
    }
}
