<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\AttributeGroupDataMapper;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyAttributeGroupMessage;
use Yiggle\Hive\Catalog\Domain\Event\CatalogSetupChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ModifyAttributeGroupMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private AttributeGroupRepositoryInterface $attributeGroups,
        private AttributeGroupDataMapper $mapper,
    ) {
    }

    public function __invoke(ModifyAttributeGroupMessage $message): AttributeGroup
    {
        $entity = $this->attributeGroups->get($message->id) ?? throw CatalogItemNotFound::of('tab', $message->id);
        $this->mapper->apply($entity, $message->input, $message->locale);

        $this->events->dispatch(new CatalogSetupChangedEvent(CatalogAdminKeys::RESOURCE_KEY_TABS, $entity->getId(), $entity->getLabels()->shownIn($message->locale), $message->locale));
        return $entity;
    }
}
