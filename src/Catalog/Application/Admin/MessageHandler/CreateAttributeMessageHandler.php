<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
use Yiggle\Hive\Catalog\Application\Admin\AttributeDataMapper;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateAttributeMessage;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CreateAttributeMessageHandler
{
    public function __construct(
        private AttributeRepositoryInterface $attributes,
        private AttributeDataMapper $mapper,
        private CatalogActivities $activities,
    ) {
    }

    public function __invoke(CreateAttributeMessage $message): Attribute
    {
        $entity = $this->mapper->create(AdminInput::of($message->data, $message->locale));
        $this->attributes->add($entity);

        $this->activities->setup(CatalogActivity::CREATED, CatalogAdminKeys::RESOURCE_KEY_PROPERTIES, $entity->getId(), $entity->getLabels(), $message->locale);
        return $entity;
    }
}
