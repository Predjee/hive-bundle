<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\ProductTypeDataMapper;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CreateProductTypeMessageHandler
{
    public function __construct(
        private ProductTypeRepositoryInterface $productTypes,
        private ProductTypeDataMapper $mapper,
        private CatalogActivities $activities,
    ) {
    }

    public function __invoke(CreateProductTypeMessage $message): ProductType
    {
        $entity = $this->mapper->create(AdminInput::of($message->data, $message->locale));
        $this->productTypes->add($entity);

        $this->activities->setup(CatalogActivity::CREATED, CatalogAdminKeys::RESOURCE_KEY_PRODUCT_TYPES, $entity->getId(), $entity->getLabels(), $message->locale);
        return $entity;
    }
}
