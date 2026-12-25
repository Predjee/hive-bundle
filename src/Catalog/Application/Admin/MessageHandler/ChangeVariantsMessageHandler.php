<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\ChangeVariantsMessage;
use Yiggle\Hive\Catalog\Application\Product\CompletenessRecorder;
use Yiggle\Hive\Catalog\Domain\Event\ProductChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductOrigin;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ChangeVariantsMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private ProductRepositoryInterface $products,
        private CompletenessRecorder $completeness,
    ) {
    }

    public function __invoke(ChangeVariantsMessage $message): Product
    {
        $product = $this->products->get($message->productId) ?? throw CatalogItemNotFound::of('product', $message->productId);
        $product->getOrigin()->guard(ProductOrigin::VARIANTS);
        foreach ($product->getVariants() as $variant) {
            if (! \in_array($variant->getId(), $message->variantIds, true)) {
                continue;
            }
            match ($message->action) {
                ChangeVariantsMessage::ACTIVATE => $variant->enable(true),
                ChangeVariantsMessage::DEACTIVATE => $variant->enable(false),
                ChangeVariantsMessage::REMOVE => $product->removeVariant($variant),
                default => throw CatalogRuleViolation::because('yiggle_hive.catalog.error.unknown_action'),
            };
        }
        $product->settleSkus();
        $this->completeness->refresh($product);
        $this->events->dispatch(new ProductChangedEvent($product->getId(), null));

        return $product;
    }
}
