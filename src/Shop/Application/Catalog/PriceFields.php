<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\ItemField;
use Yiggle\Hive\Catalog\Application\Admin\ItemFieldsInterface;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Price\Prices;

/**
 * The price on the product's page, on each variant and in files.
 *
 * @internal
 */
final readonly class PriceFields implements ItemFieldsInterface
{
    public const string FIELD = 'shopPrice';

    private const string LABEL = 'yiggle_hive.shop.price.label';

    /**
     * A thousand million in most currencies, which a database integer holds in cents.
     */
    private const int MAX_WHOLE_DIGITS = 7;

    public function __construct(
        private Prices $prices,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'hive_shop_price';
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->text(self::FIELD, self::LABEL)->help('yiggle_hive.shop.price.help')->colspan(3);
    }

    #[\Override]
    public function fields(): array
    {
        return [new ItemField(self::FIELD, self::LABEL, 'price')];
    }

    #[\Override]
    public function read(string $productId, array $itemIds, string $locale): array
    {
        return array_map(fn (Money $price): array => [
            self::FIELD => $this->prices->currency->toDecimal($price->minor),
        ], $this->prices->own($productId, $itemIds));
    }

    #[\Override]
    public function write(string $productId, string $itemId, array $data, string $locale): void
    {
        if (\array_key_exists(self::FIELD, $data)) {
            $this->prices->change($productId, $itemId, $this->minor($data[self::FIELD]));
        }
    }

    /**
     * An amount as people type it, `12,50` or `12.50`; more decimals than the currency has are refused, not rounded.
     *
     * @throws CatalogRuleViolation
     */
    private function minor(mixed $entered): ?int
    {
        $text = \is_scalar($entered) ? trim((string) $entered) : '';
        if ($text === '') {
            return null;
        }
        $digits = $this->prices->currency->fractionDigits;
        if (preg_match(\sprintf('/^\d{1,%d}(?:[.,]\d{1,%d})?$/D', self::MAX_WHOLE_DIGITS, max(1, $digits)), $text) !== 1 || ($digits === 0 && ! ctype_digit($text))) {
            throw CatalogRuleViolation::at(self::FIELD, 'yiggle_hive.shop.price.invalid', [
                '{price}' => $text,
            ]);
        }

        return $this->prices->currency->toMinor($text);
    }
}
