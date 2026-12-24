<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\CatalogUsageInterface;
use Yiggle\Hive\Catalog\Application\Admin\Event\CatalogSetupRemoved;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveAttributeGroupMessage;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;

/**
 * A tab goes only while it holds no properties; *General* stays.
 *
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class RemoveAttributeGroupMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private AttributeGroupRepositoryInterface $groups,
        private CatalogUsageInterface $usage,
    ) {
    }

    public function __invoke(RemoveAttributeGroupMessage $message): void
    {
        $group = $this->groups->get($message->id) ?? throw CatalogItemNotFound::of('tab', $message->id);
        if ($group->isGeneral()) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.general_tab_stays');
        }
        $count = $this->usage->attributesIn($group);
        if ($count > 0) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.tab_in_use', [
                '{count}' => $count,
            ]);
        }
        $this->groups->remove($group);
        $this->events->dispatch(new CatalogSetupRemoved(CatalogAdminKeys::RESOURCE_KEY_TABS, $group->getId(), $group->getLabels()->first()));
    }
}
