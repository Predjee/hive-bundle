<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\CatalogUsageInterface;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\Event\CatalogSetupChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * Gives a filterable number a free search slot and takes it back when it no longer filters. Products are indexed again when
 * a property is searched in another way; the schema stays as it is.
 *
 * @internal
 */
final readonly class SearchSlots
{
    public function __construct(
        private AttributeRepositoryInterface $attributes,
        private AttributeTypeRegistry $types,
        private CatalogUsageInterface $usage,
        private MessageBusInterface $bus,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    #[AsEventListener]
    public function onSetupChanged(CatalogSetupChangedEvent $event): void
    {
        $attribute = $event->resourceKey === CatalogAdminKeys::RESOURCE_KEY_PROPERTIES ? $this->attributes->get($event->id) : null;
        if ($attribute === null) {
            return;
        }
        $slot = $this->wanted($attribute);
        if ($slot === $attribute->getFiltering()->searchSlot() && ! $event->changesSearch) {
            return;
        }
        $attribute->filter($attribute->getFiltering()->withSearchSlot($slot));
        $ids = $this->usage->productIdsThatCanHave($attribute);
        if ($ids !== []) {
            $this->bus->dispatch(new ProductsChanged($ids));
        }
    }

    private function wanted(Attribute $attribute): ?int
    {
        if (! $attribute->getFiltering()->isOn() || ! $this->types->has($attribute->getType()) || $this->types->get($attribute->getType())->filterKind($attribute->getSettings()) !== FilterKind::Range) {
            return null;
        }

        return $attribute->getFiltering()->searchSlot() ?? $this->free();
    }

    /**
     * @throws CatalogRuleViolation
     */
    private function free(): int
    {
        $taken = array_map(static fn (Attribute $attribute): ?int => $attribute->getFiltering()->searchSlot(), $this->attributes->all());
        for ($slot = 0; $slot < CatalogIndexFields::NUMBER_SLOTS; ++$slot) {
            if (! \in_array($slot, $taken, true)) {
                return $slot;
            }
        }

        throw CatalogRuleViolation::at('filterable', 'yiggle_hive.catalog.error.too_many_number_filters', [
            '{count}' => CatalogIndexFields::NUMBER_SLOTS,
        ]);
    }
}
