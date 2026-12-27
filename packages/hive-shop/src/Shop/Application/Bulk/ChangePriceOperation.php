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
 * Every price of each chosen product up or down by a percentage, rounded to whole cents.
 *
 * @internal
 */
final readonly class ChangePriceOperation implements BulkOperationInterface
{
    private const string DIRECTION = 'change_price_direction';

    private const string PERCENT = 'change_price_percent';

    private const string DOWN = 'down';

    private const string UP = 'up';

    public function __construct(
        private Prices $prices,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'change_price';
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.shop.bulk.change_price';
    }

    #[\Override]
    public function fields(BulkFields $fields): void
    {
        $fields->fields()->singleSelect(self::DIRECTION, 'yiggle_hive.shop.bulk.direction')->choices([
            self::DOWN => 'yiggle_hive.shop.bulk.down',
            self::UP => 'yiggle_hive.shop.bulk.up',
        ])->defaultValue(self::DOWN)->colspan(6);
        $fields->fields()->number(self::PERCENT, 'yiggle_hive.shop.bulk.percent')->required()->colspan(6);
    }

    #[\Override]
    public function apply(ProductEditorInterface $product, BulkInput $input): void
    {
        $percent = $input->int(self::PERCENT) ?? 0;
        $down = $input->string(self::DIRECTION) !== self::UP;
        if ($percent < 1 || $percent > ($down ? 99 : 1000)) {
            throw BulkRefusal::because('yiggle_hive.shop.bulk.percent_range');
        }
        $prices = $this->prices->ownOfAll($product->id());
        if ($prices === []) {
            throw BulkRefusal::because('yiggle_hive.shop.bulk.no_price');
        }
        foreach ($prices as $itemId => $price) {
            $this->prices->change($product->id(), $itemId, intdiv($price->minor * ($down ? 100 - $percent : 100 + $percent) + 50, 100));
        }
    }
}
