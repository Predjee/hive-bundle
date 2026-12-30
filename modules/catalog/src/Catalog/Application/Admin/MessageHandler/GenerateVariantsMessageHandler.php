<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\GenerateVariantsMessage;
use Yiggle\Hive\Catalog\Application\Product\CompletenessRecorder;
use Yiggle\Hive\Catalog\Application\Product\SkuGuard;
use Yiggle\Hive\Catalog\Application\Product\VariantGenerator;
use Yiggle\Hive\Catalog\Domain\Event\ProductChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Sku;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class GenerateVariantsMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private ProductRepositoryInterface $products,
        private VariantGenerator $generator,
        private SkuGuard $skus,
        private CompletenessRecorder $completeness,
    ) {
    }

    public function __invoke(GenerateVariantsMessage $message): Product
    {
        $product = $this->products->get($message->productId) ?? throw CatalogItemNotFound::of('product', $message->productId);
        $made = $this->generator->generate($product, $message->axisValues, $message->skuPattern);
        $ownIds = [
            $product->getId(),
            ...array_map(static fn (Variant $variant): string => $variant->getId(), $product->getVariants()),
        ];
        foreach ($made as $variant) {
            $this->skus->free(Sku::optional($variant->getSku()), $ownIds);
        }
        $this->completeness->refresh($product);
        $this->events->dispatch(new ProductChangedEvent($product->getId(), null));

        return $product;
    }
}
