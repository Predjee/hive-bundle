<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * What a type needs to present a value: the property's settings, the locale and the labels of what the value points
 * to, looked up by the catalogue in one go for every value it presents.
 *
 * @api
 */
final readonly class PresentationContext
{
    /**
     * @param array<string, string> $optionLabels option id => label in the locale
     * @param array<string, string> $referenceLabels "kind:id" => label in the locale
     */
    public function __construct(
        public AttributeSettings $settings,
        public string $locale,
        private array $optionLabels = [],
        private array $referenceLabels = [],
    ) {
    }

    public function optionLabel(string $optionId): string
    {
        return $this->optionLabels[$optionId] ?? '';
    }

    public function referenceLabel(StoredValue $reference): string
    {
        return $this->referenceLabels[$reference->referenceKind . ':' . $reference->asString()] ?? '';
    }
}
