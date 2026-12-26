<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentationContext;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;

/**
 * A property's value as a visitor reads it, in one language.
 *
 * @internal
 */
final readonly class PropertyPresenter
{
    public function __construct(
        private AttributeTypeRegistry $types,
        private TranslatorInterface $translator,
    ) {
    }

    public function present(Attribute $attribute, AttributeValue $value, string $locale): PresentedValue
    {
        if ($value->isEmpty()) {
            return PresentedValue::none();
        }
        $presented = $this->types->get($attribute->getType())->present($value, new PresentationContext($attribute->getSettings(), $locale, self::choiceLabels($attribute, $locale)));

        // A yes-or-no property without words of its own has the site's.
        return $presented->text === '' && \is_bool($presented->raw)
            ? new PresentedValue($this->translator->trans($presented->raw ? 'yiggle_hive.catalog.yes' : 'yiggle_hive.catalog.no', [], 'yiggle_hive', $locale ?: null), $presented->raw)
            : $presented;
    }

    /**
     * @return array<string, string> option id => label
     */
    private static function choiceLabels(Attribute $attribute, string $locale): array
    {
        $labels = [];
        foreach ($attribute->getChoices() as $choice) {
            $labels[$choice->getId()] = $choice->getLabels()->in($locale) ?? $choice->getLabels()->first();
        }

        return $labels;
    }
}
