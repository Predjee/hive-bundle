<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\ProductTabInterface;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shop\Application\Sale\PlannedSale;
use Yiggle\Hive\Shop\Application\Sale\SaleMoments;
use Yiggle\Hive\Shop\Application\Sale\SaleRefused;
use Yiggle\Hive\Shop\Application\Sale\Sales;

/**
 * The sale of a product and all its variants, on the product's page.
 *
 * @internal
 */
final readonly class SaleTab implements ProductTabInterface
{
    private const string LABEL = 'yiggle_hive.shop.sale.';

    public function __construct(
        private Sales $sales,
        private SaleMoments $moments,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'hive_shop_sale';
    }

    #[\Override]
    public function title(): string
    {
        return self::LABEL . 'title';
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->text(Sales::VALUE, self::LABEL . 'value')->help(self::LABEL . 'value_info');
        $form->dateTime(Sales::FROM, self::LABEL . 'from')->help(self::LABEL . 'from_info')->colspan(6);
        $form->dateTime(Sales::UNTIL, self::LABEL . 'until')->help(self::LABEL . 'until_info')->colspan(6);
    }

    #[\Override]
    public function read(string $productId, string $locale): array
    {
        $sale = $this->sales->open($productId);

        return [
            Sales::VALUE => $sale === null ? null : $this->sales->write($sale->getValue()),
            Sales::FROM => $this->moments->write($sale?->getStartsAt()),
            Sales::UNTIL => $this->moments->write($sale?->getEndsAt()),
        ];
    }

    #[\Override]
    public function write(string $productId, array $data, string $locale): void
    {
        $entered = \is_scalar($data[Sales::VALUE] ?? null) ? trim((string) $data[Sales::VALUE]) : '';
        if ($entered === '') {
            $this->sales->end($productId);

            return;
        }
        $value = $this->sales->read($entered) ?? throw CatalogRuleViolation::at(Sales::VALUE, self::LABEL . 'invalid', [
            '{value}' => $entered,
        ]);
        try {
            $this->sales->plan($productId, new PlannedSale($value, $this->moments->read($data[Sales::FROM] ?? null, Sales::FROM), $this->moments->read($data[Sales::UNTIL] ?? null, Sales::UNTIL)));
        } catch (SaleRefused $refused) {
            throw CatalogRuleViolation::at($refused->field, $refused->getMessage());
        }
    }
}
