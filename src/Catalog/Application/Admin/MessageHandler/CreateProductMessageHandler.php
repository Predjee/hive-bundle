<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductWriter;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CreateProductMessageHandler
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private ProductTypeRepositoryInterface $productTypes,
        private ProductWriter $writer,
        private WebsitePublicationInterface $website,
        private CatalogActivities $activities,
    ) {
    }

    public function __invoke(CreateProductMessage $message): Product
    {
        $productType = $this->productTypes->get($message->productTypeId) ?? throw CatalogItemNotFound::of('product type', $message->productTypeId);
        $product = $this->writer->create($productType, AdminInput::of($message->data, $message->locale));
        $this->products->add($product);
        $this->website->productChanged($product);

        $this->activities->product(CatalogActivity::CREATED, $product, $message->locale);
        return $product;
    }
}
