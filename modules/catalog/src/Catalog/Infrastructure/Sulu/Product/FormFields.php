<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Product;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\ItemMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;

/**
 * The fields of a form, also those in its sections.
 *
 * @internal
 */
final class FormFields
{
    private function __construct()
    {
    }

    /**
     * @param array<ItemMetadata> $items
     *
     * @return iterable<FieldMetadata>
     */
    public static function in(array $items): iterable
    {
        foreach ($items as $item) {
            if ($item instanceof SectionMetadata) {
                yield from self::in($item->getItems());
            }
            if ($item instanceof FieldMetadata) {
                yield $item;
            }
        }
    }
}
