<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\AttributeDataMapper;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateAttributeMessage;
use Yiggle\Hive\Catalog\Domain\Event\CatalogSetupChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CreateAttributeMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private AttributeRepositoryInterface $attributes,
        private AttributeDataMapper $mapper,
    ) {
    }

    public function __invoke(CreateAttributeMessage $message): Attribute
    {
        $entity = $this->mapper->create($message->input, $message->behaviour, $message->filtering, $message->locale);
        $this->attributes->add($entity);

        $this->events->dispatch(new CatalogSetupChangedEvent(CatalogAdminKeys::RESOURCE_KEY_PROPERTIES, $entity->getId(), $entity->getLabels()->shownIn($message->locale), $message->locale, true));
        return $entity;
    }
}
