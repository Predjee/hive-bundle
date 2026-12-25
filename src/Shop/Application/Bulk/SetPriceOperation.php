<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Bulk;

use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\BulkInput;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperationInterface;
use Yiggle\Hive\Catalog\Application\Bulk\BulkRefusal;
use Yiggle\Hive\Catalog\Application\Bulk\ProductEditorInterface;
use Yiggle\Hive\Shop\Application\Price\Prices;

/**
 * One price for each chosen product and all its variants; empty takes them out of sale.
 *
 * @internal
 */
final readonly class SetPriceOperation implements BulkOperationInterface
{
    private const string AMOUNT = 'set_price_amount';

    public function __construct(
        private Prices $prices,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'set_price';
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.shop.bulk.set_price';
    }

    #[\Override]
    public function fields(BulkFields $fields): void
    {
        $fields->fields()->text(self::AMOUNT, 'yiggle_hive.shop.price.label')->help('yiggle_hive.shop.bulk.set_price_info');
    }

    #[\Override]
    public function apply(ProductEditorInterface $product, BulkInput $input): void
    {
        $entered = $input->string(self::AMOUNT);
        $this->prices->changeAll($product->id(), $entered === null ? null : $this->prices->read($entered) ?? throw BulkRefusal::because('yiggle_hive.shop.price.invalid', [
            '{price}' => $entered,
        ]));
    }
}
