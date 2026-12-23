<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
use Yiggle\Hive\Catalog\Application\Admin\AttributeDataMapper;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyAttributeMessage;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ModifyAttributeMessageHandler
{
    public function __construct(
        private AttributeRepositoryInterface $attributes,
        private AttributeDataMapper $mapper,
        private CatalogActivities $activities,
    ) {
    }

    public function __invoke(ModifyAttributeMessage $message): Attribute
    {
        $entity = $this->attributes->get($message->id) ?? throw CatalogItemNotFound::of('property', $message->id);
        $this->mapper->apply($entity, AdminInput::of($message->data, $message->locale));

        $this->activities->setup(CatalogActivity::MODIFIED, CatalogAdminKeys::RESOURCE_KEY_PROPERTIES, $entity->getId(), $entity->getLabels(), $message->locale);
        return $entity;
    }
}
