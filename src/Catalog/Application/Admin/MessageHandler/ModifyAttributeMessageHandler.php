<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\AttributeDataMapper;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyAttributeMessage;
use Yiggle\Hive\Catalog\Domain\Event\CatalogSetupChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ModifyAttributeMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private AttributeRepositoryInterface $attributes,
        private AttributeDataMapper $mapper,
    ) {
    }

    public function __invoke(ModifyAttributeMessage $message): Attribute
    {
        $entity = $this->attributes->get($message->id) ?? throw CatalogItemNotFound::of('property', $message->id);
        $this->mapper->apply($entity, $message->input, $message->behaviour, $message->filtering, $message->locale);

        $this->events->dispatch(new CatalogSetupChangedEvent(CatalogAdminKeys::RESOURCE_KEY_PROPERTIES, $entity->getId(), $entity->getLabels()->shownIn($message->locale), $message->locale));
        return $entity;
    }
}
