<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\ProductTypeDataMapper;
use Yiggle\Hive\Catalog\Domain\Event\CatalogSetupChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CreateProductTypeMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private ProductTypeRepositoryInterface $productTypes,
        private ProductTypeDataMapper $mapper,
    ) {
    }

    public function __invoke(CreateProductTypeMessage $message): ProductType
    {
        $entity = $this->mapper->create($message->input, $message->roles, $message->locale);
        $this->productTypes->add($entity);

        $this->events->dispatch(new CatalogSetupChangedEvent(CatalogAdminKeys::RESOURCE_KEY_PRODUCT_TYPES, $entity->getId(), $entity->getLabels()->shownIn($message->locale), $message->locale, true));
        return $entity;
    }
}
