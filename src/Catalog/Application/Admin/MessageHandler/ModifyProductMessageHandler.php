<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\ProductTabInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductWriter;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ModifyProductMessageHandler
{
    /**
     * @param iterable<ProductTabInterface> $tabs
     */
    public function __construct(
        private ProductRepositoryInterface $products,
        private ProductWriter $writer,
        private WebsitePublicationInterface $website,
        private CatalogActivities $activities,
        #[AutowireIterator(ProductTabInterface::TAG)]
        private iterable $tabs = [],
    ) {
    }

    public function __invoke(ModifyProductMessage $message): Product
    {
        $product = $this->products->get($message->id) ?? throw CatalogItemNotFound::of('product', $message->id);
        $this->writer->apply($product, AdminInput::of($message->data, $message->locale));
        foreach ($this->tabs as $tab) {
            $tab->write($product->getId(), $message->data, $message->locale);
        }
        $this->website->productChanged($product);

        $this->activities->product(CatalogActivity::MODIFIED, $product, $message->locale);
        return $product;
    }
}
