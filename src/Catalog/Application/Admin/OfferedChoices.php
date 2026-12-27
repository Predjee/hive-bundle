<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Domain\Event\CatalogSetupChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;

/**
 * Finds a property's choice by what people call it, and adds one that is not there yet.
 *
 * @internal
 */
final readonly class OfferedChoices
{
    public function __construct(
        private EventDispatcherInterface $events,
    ) {
    }

    /**
     * By its code or its name in any language.
     */
    public function find(Attribute $attribute, string $name): ?AttributeOption
    {
        $wanted = mb_strtolower(trim($name));

        return array_find($attribute->getChoices(), static fn (AttributeOption $choice): bool => \in_array($wanted, array_map(mb_strtolower(...), [$choice->getCode(), ...array_values($choice->getLabels()->all())]), true));
    }

    /**
     * @throws CatalogRuleViolation without a name, or when there are too many
     */
    public function offer(Attribute $attribute, string $name, string $locale): AttributeOption
    {
        $found = $this->find($attribute, $name);
        if ($found !== null) {
            return $found;
        }
        if (\count($attribute->getChoices()) >= AttributeChoicesMapper::MAX_CHOICES) {
            throw CatalogRuleViolation::at('label', 'yiggle_hive.catalog.error.too_many_choices', [
                '{max}' => AttributeChoicesMapper::MAX_CHOICES,
            ]);
        }
        $labels = SetupFields::label(Labels::of([]), $locale, trim($name), 'label');
        $taken = array_map(static fn (AttributeOption $choice): string => $choice->getCode(), $attribute->getChoices());
        $choice = $attribute->offerChoice(Code::chosenForChoice(null, $labels, static fn (string $code): bool => \in_array($code, $taken, true)), $labels);
        $this->events->dispatch(new CatalogSetupChangedEvent(CatalogAdminKeys::RESOURCE_KEY_PROPERTIES, $attribute->getId(), $attribute->getLabels()->shownIn($locale), $locale));

        return $choice;
    }
}
