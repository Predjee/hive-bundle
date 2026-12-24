<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\CatalogUsageInterface;
use Yiggle\Hive\Catalog\Application\Admin\Event\CatalogSetupRemoved;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveAttributeMessage;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * A property goes only while no product type uses it; `name` stays.
 *
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class RemoveAttributeMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private AttributeRepositoryInterface $attributes,
        private CatalogUsageInterface $usage,
    ) {
    }

    public function __invoke(RemoveAttributeMessage $message): void
    {
        $attribute = $this->attributes->get($message->id) ?? throw CatalogItemNotFound::of('property', $message->id);
        if ($attribute->isName()) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.name_is_fixed');
        }
        $count = $this->usage->productTypesUsing($attribute);
        if ($count > 0) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.property_in_use', [
                '{count}' => $count,
            ]);
        }
        $this->attributes->remove($attribute);
        $this->events->dispatch(new CatalogSetupRemoved(CatalogAdminKeys::RESOURCE_KEY_PROPERTIES, $attribute->getId(), $attribute->getLabels()->first()));
    }
}
