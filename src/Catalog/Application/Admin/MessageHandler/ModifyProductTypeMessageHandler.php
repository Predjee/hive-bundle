<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\ProductTypeDataMapper;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ModifyProductTypeMessageHandler
{
    public function __construct(
        private ProductTypeRepositoryInterface $productTypes,
        private ProductTypeDataMapper $mapper,
    ) {
    }

    public function __invoke(ModifyProductTypeMessage $message): ProductType
    {
        $entity = $this->productTypes->get($message->id) ?? throw CatalogItemNotFound::of('product type', $message->id);
        $this->mapper->apply($entity, AdminInput::of($message->data, $message->locale));

        return $entity;
    }
}
