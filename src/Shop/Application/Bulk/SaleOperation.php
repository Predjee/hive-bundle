<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Bulk;

use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\BulkInput;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperationInterface;
use Yiggle\Hive\Catalog\Application\Bulk\BulkRefusal;
use Yiggle\Hive\Catalog\Application\Bulk\ProductEditorInterface;
use Yiggle\Hive\Shop\Application\Sale\PlannedSale;
use Yiggle\Hive\Shop\Application\Sale\SaleRefused;
use Yiggle\Hive\Shop\Application\Sale\Sales;

/**
 * Puts each chosen product and its variants in the sale; without a price or percentage it takes them out.
 *
 * @internal
 */
final readonly class SaleOperation implements BulkOperationInterface
{
    private const string LABEL = 'yiggle_hive.shop.sale.';

    private const string VALUE = 'sale_value';

    private const string FROM = 'sale_from';

    private const string UNTIL = 'sale_until';

    public function __construct(
        private Sales $sales,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'sale';
    }

    #[\Override]
    public function label(): string
    {
        return self::LABEL . 'bulk';
    }

    #[\Override]
    public function fields(BulkFields $fields): void
    {
        $fields->fields()->text(self::VALUE, self::LABEL . 'value')->help(self::LABEL . 'bulk_info');
        $fields->fields()->dateTime(self::FROM, self::LABEL . 'from')->help(self::LABEL . 'from_info')->colspan(6);
        $fields->fields()->dateTime(self::UNTIL, self::LABEL . 'until')->help(self::LABEL . 'until_info')->colspan(6);
    }

    #[\Override]
    public function apply(ProductEditorInterface $product, BulkInput $input): void
    {
        $entered = $input->string(self::VALUE);
        if ($entered === null) {
            $this->sales->end($product->id());

            return;
        }
        $value = $this->sales->read($entered) ?? throw BulkRefusal::because(self::LABEL . 'invalid', [
            '{value}' => $entered,
        ]);
        try {
            $this->sales->plan($product->id(), new PlannedSale($value, self::moment($input->string(self::FROM)), self::moment($input->string(self::UNTIL))));
        } catch (SaleRefused $refused) {
            throw BulkRefusal::because($refused->getMessage());
        }
    }

    /**
     * @throws BulkRefusal
     */
    private static function moment(?string $entered): ?\DateTimeImmutable
    {
        try {
            return $entered === null ? null : new \DateTimeImmutable($entered);
        } catch (\DateMalformedStringException) {
            throw BulkRefusal::because(self::LABEL . 'no_date');
        }
    }
}
