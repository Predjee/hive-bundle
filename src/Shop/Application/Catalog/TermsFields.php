<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\ItemField;
use Yiggle\Hive\Catalog\Application\Admin\ItemFieldsInterface;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shop\Domain\Model\Terms;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;
use Yiggle\Hive\Shop\Domain\SaleTerms;

/**
 * The VAT rate and what is sold, beside the price.
 *
 * @internal
 */
final readonly class TermsFields implements ItemFieldsInterface
{
    public const string TAX = 'shopTaxCategory';

    public const string SUPPLY = 'shopSupply';

    /**
     * The choices, "Standard rate (21%)", from the seller's own rates; registered in a Sulu host.
     */
    public const string TAX_CHOICES = 'yiggle_hive.shop.tax_choices';

    private const string LABEL = 'yiggle_hive.shop.terms.';

    public function __construct(
        private TermsRepositoryInterface $terms,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'hive_shop_terms';
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->singleSelect(self::TAX, self::LABEL . 'tax')->choicesFrom(self::TAX_CHOICES)->help(self::LABEL . 'tax_info')->colspan(4);
        $choices = [
            '' => self::LABEL . 'supply_default',
        ];
        foreach (SaleTerms::kinds() as $kind) {
            $choices[$kind->value] = self::LABEL . 'supply_' . $kind->value;
        }
        $form->singleSelect(self::SUPPLY, self::LABEL . 'supply')->choices($choices)->help(self::LABEL . 'supply_info')->colspan(4);
    }

    #[\Override]
    public function fields(): array
    {
        return [new ItemField(self::TAX, self::LABEL . 'tax', 'tax_category'), new ItemField(self::SUPPLY, self::LABEL . 'supply', 'supply')];
    }

    #[\Override]
    public function read(string $productId, array $itemIds, string $locale): array
    {
        return array_map(static fn (Terms $terms): array => [
            self::TAX => $terms->getTaxCategory()?->value,
            self::SUPPLY => $terms->getSupplyKind()?->value,
        ], $this->terms->ofProduct($productId));
    }

    #[\Override]
    public function write(string $productId, string $itemId, array $data, string $locale): void
    {
        $terms = $this->terms->ofProduct($productId)[$itemId] ?? null;
        if ($terms === null) {
            if (array_filter($data) === []) {
                return;
            }
            $terms = new Terms($itemId, $productId);
            $this->terms->add($terms);
        }
        if (\array_key_exists(self::TAX, $data)) {
            $terms->tax(self::chosen(self::TAX, $data[self::TAX], TaxCategory::cases()));
        }
        if (\array_key_exists(self::SUPPLY, $data)) {
            $terms->supply(self::chosen(self::SUPPLY, $data[self::SUPPLY], SaleTerms::kinds()));
        }
    }

    /**
     * @template T of TaxCategory|SupplyKind
     *
     * @param list<T> $allowed
     *
     * @return T|null
     *
     * @throws CatalogRuleViolation
     */
    private static function chosen(string $field, mixed $value, array $allowed): TaxCategory|SupplyKind|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        return array_find($allowed, static fn (TaxCategory|SupplyKind $case): bool => $case->value === $value) ?? throw CatalogRuleViolation::at($field, 'yiggle_hive.shop.terms.unknown', [
            '{value}' => \is_scalar($value) ? (string) $value : '',
            '{values}' => implode(', ', array_map(static fn (TaxCategory|SupplyKind $case): string => $case->value, $allowed)),
        ]);
    }
}
