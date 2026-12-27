<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\AttributeGroupDataMapper;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateAttributeGroupMessage;
use Yiggle\Hive\Catalog\Domain\Event\CatalogSetupChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CreateAttributeGroupMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private AttributeGroupRepositoryInterface $attributeGroups,
        private AttributeGroupDataMapper $mapper,
    ) {
    }

    public function __invoke(CreateAttributeGroupMessage $message): AttributeGroup
    {
        $entity = $this->mapper->create($message->input, $message->locale);
        $this->attributeGroups->add($entity);

        $this->events->dispatch(new CatalogSetupChangedEvent(CatalogAdminKeys::RESOURCE_KEY_TABS, $entity->getId(), $entity->getLabels()->shownIn($message->locale), $message->locale, true));
        return $entity;
    }
}
