<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
use Yiggle\Hive\Catalog\Application\Admin\AttributeGroupDataMapper;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateAttributeGroupMessage;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CreateAttributeGroupMessageHandler
{
    public function __construct(
        private AttributeGroupRepositoryInterface $attributeGroups,
        private AttributeGroupDataMapper $mapper,
        private CatalogActivities $activities,
    ) {
    }

    public function __invoke(CreateAttributeGroupMessage $message): AttributeGroup
    {
        $entity = $this->mapper->create(AdminInput::of($message->data, $message->locale));
        $this->attributeGroups->add($entity);

        $this->activities->setup(CatalogActivity::CREATED, CatalogAdminKeys::RESOURCE_KEY_TABS, $entity->getId(), $entity->getLabels(), $message->locale);
        return $entity;
    }
}
