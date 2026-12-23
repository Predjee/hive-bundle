<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * A change editors can make to many products at once from the product list. The catalogue offers every operation in
 * *Change products*, shows its fields when it is chosen, and applies it product by product in the background; a
 * refused product is listed with its reason and the others go on.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface BulkOperationInterface
{
    public const string TAG = 'yiggle_hive.catalog.bulk_operation';

    /**
     * Static, so duplicates are found when the container is compiled; lower case and underscores.
     */
    public static function key(): string;

    /**
     * Translation key (domain `admin`, EN and NL) of the operation in the choice.
     */
    public function label(): string;

    /**
     * The fields the editor fills in for this operation; their names start with the key, so they never clash with
     * another operation's.
     */
    public function fields(BulkFields $fields): void;

    /**
     * Changes one product as the input says, only through the editor, so the catalogue's rules hold.
     *
     * @throws BulkRefusal when this product cannot take the change
     */
    public function apply(ProductEditorInterface $product, BulkInput $input): void;
}
