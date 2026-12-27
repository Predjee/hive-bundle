<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\OfferChoiceMessage;
use Yiggle\Hive\Catalog\Application\Admin\OfferedChoices;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class OfferChoiceMessageHandler
{
    public function __construct(
        private AttributeRepositoryInterface $attributes,
        private OfferedChoices $choices,
    ) {
    }

    public function __invoke(OfferChoiceMessage $message): AttributeOption
    {
        $attribute = $this->attributes->get($message->attributeId) ?? throw CatalogItemNotFound::of('property', $message->attributeId);

        return $this->choices->offer($attribute, $message->label, $message->locale);
    }
}
