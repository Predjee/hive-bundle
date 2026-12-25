<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;

/**
 * Fields another slice or a host adds to every sellable item, such as a price: on the product's page, on each variant
 * and as columns in import and export files. A variant's empty field reads the product's value. Autoconfigured services
 * are tagged.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface ItemFieldsInterface extends AdminFormInterface
{
    public const string TAG = 'yiggle_hive.catalog.item_fields';

    /**
     * Every field of the form.
     *
     * @return list<ItemField>
     */
    public function fields(): array;

    /**
     * The values each item holds itself, by product or variant id and field; an item without any may be left out.
     *
     * @param list<string> $itemIds
     *
     * @return array<string, array<string, mixed>>
     */
    public function read(string $productId, array $itemIds, string $locale): array;

    /**
     * Called in the transaction that saves the product. A field that was emptied is null and one that is not in a file
     * is left out; a file gives its cells as text. Throw a CatalogRuleViolation to refuse a value.
     *
     * @param array<string, mixed> $data by field
     */
    public function write(string $productId, string $itemId, array $data, string $locale): void;
}
