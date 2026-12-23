<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\CopyProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductCopies;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CopyProductMessageHandler
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private ProductCopies $copies,
        private WebsitePublicationInterface $website,
        private CatalogActivities $activities,
    ) {
    }

    public function __invoke(CopyProductMessage $message): Product
    {
        $original = $this->products->get($message->productId) ?? throw CatalogItemNotFound::of('product', $message->productId);
        $copy = $this->copies->copy($original, $message->sku, $message->withVariants);
        $this->website->productChanged($copy);
        $this->activities->product(CatalogActivity::CREATED, $copy, $message->locale);

        return $copy;
    }
}
