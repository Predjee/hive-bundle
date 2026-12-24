<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\AttributeChoicesMapper;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\OfferChoiceMessage;
use Yiggle\Hive\Catalog\Application\Admin\SetupFields;
use Yiggle\Hive\Catalog\Domain\Event\CatalogSetupChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class OfferChoiceMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private AttributeRepositoryInterface $attributes,
    ) {
    }

    public function __invoke(OfferChoiceMessage $message): AttributeOption
    {
        $attribute = $this->attributes->get($message->attributeId) ?? throw CatalogItemNotFound::of('property', $message->attributeId);
        $label = trim($message->label);
        foreach ($attribute->getChoices() as $choice) {
            if (mb_strtolower($choice->getLabels()->in($message->locale) ?? $choice->getLabels()->first()) === mb_strtolower($label)) {
                return $choice;
            }
        }
        if (\count($attribute->getChoices()) >= AttributeChoicesMapper::MAX_CHOICES) {
            throw CatalogRuleViolation::at('label', 'yiggle_hive.catalog.error.too_many_choices', [
                '{max}' => AttributeChoicesMapper::MAX_CHOICES,
            ]);
        }
        $labels = SetupFields::label(Labels::of([]), $message->locale, $label, 'label');
        $taken = array_map(static fn (AttributeOption $choice): string => $choice->getCode(), $attribute->getChoices());
        $choice = $attribute->offerChoice(Code::chosen(null, $labels, static fn (string $code): bool => \in_array($code, $taken, true)), $labels);

        $this->events->dispatch(new CatalogSetupChangedEvent(CatalogAdminKeys::RESOURCE_KEY_PROPERTIES, $attribute->getId(), $attribute->getLabels()->shownIn($message->locale), $message->locale));

        return $choice;
    }
}
