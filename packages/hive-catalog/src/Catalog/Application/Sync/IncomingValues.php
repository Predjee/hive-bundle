<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Sync;

use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Job\ItemRefused;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\ProductLevel;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;

/**
 * An incoming item's values as the product writers take them: per language, choices by id.
 *
 * @internal
 */
final readonly class IncomingValues
{
    public function __construct(
        private ContentLocalesInterface $locales,
        private AttributeTypeRegistry $types,
        private IncomingChoices $choices,
    ) {
    }

    /**
     * @param array<string, mixed> $identity the product form's identity fields, sent in every language
     *
     * @return array<string, array<string, mixed>> the writers' input by language, the main one first
     *
     * @throws ItemRefused
     */
    public function payloads(ProductType $type, ProductLevel $level, IncomingItem $item, array $identity): array
    {
        $payloads = [
            $this->locales->all()[0] => [],
        ];
        foreach ($item->values as $code => $value) {
            $attribute = self::attribute($type, $level, $code);
            foreach ($this->byLocale($attribute, $value) as $locale => $input) {
                $payloads[$locale][$code] = $this->types->get($attribute->getType())->usesChoices() ? $this->choices->input($attribute, $input) : $input;
            }
        }

        return array_map(static fn (array $values): array => $identity + [
            'values' => $values,
        ], $payloads);
    }

    /**
     * @throws ItemRefused
     */
    private static function attribute(ProductType $type, ProductLevel $level, string $code): Attribute
    {
        $link = array_find($type->getAttributes(), static fn ($link): bool => $link->getAttribute()->getCode()->value === $code);
        if ($link === null || ! $link->getMode()->isSetOn($level)) {
            throw new ItemRefused('yiggle_hive.catalog.sync.error.' . ($link === null ? 'no_property' : 'not_at_level'), [
                '{property}' => $code,
                '{type}' => $type->getCode()->value,
            ]);
        }

        return $link->getAttribute();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ItemRefused
     */
    private function byLocale(Attribute $attribute, mixed $value): array
    {
        $locales = $this->locales->all();
        if (! $attribute->isTranslatable() || ! \is_array($value) || array_is_list($value)) {
            return [
                $locales[0] => $value,
            ];
        }
        $unknown = array_diff(array_map(strval(...), array_keys($value)), $locales);
        if ($unknown !== []) {
            throw new ItemRefused('yiggle_hive.catalog.sync.error.no_language', [
                '{language}' => implode(', ', $unknown),
                '{property}' => $attribute->getCode()->value,
            ]);
        }

        return $value;
    }
}
