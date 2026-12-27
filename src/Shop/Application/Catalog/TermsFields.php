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
use Yiggle\Hive\Shop\Domain\WithdrawalRight;

/**
 * The VAT rate and what is sold, beside the price.
 *
 * @internal
 */
final readonly class TermsFields implements ItemFieldsInterface
{
    public const string TAX = 'shopTaxCategory';

    public const string SUPPLY = 'shopSupply';

    public const string WITHDRAWAL = 'shopWithdrawal';

    public const string LATER = 'shopLaterDays';

    public const string GIFT_CARD = 'shopGiftCard';

    private const int MOST_DAYS = 730;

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
        $form->singleSelect(self::WITHDRAWAL, self::LABEL . 'withdrawal')->choices([
            '' => self::LABEL . 'withdrawal_default',
            WithdrawalRight::Allowed->value => self::LABEL . 'withdrawal_allowed',
            WithdrawalRight::Excluded->value => self::LABEL . 'withdrawal_excluded',
        ])->help(self::LABEL . 'withdrawal_info')->colspan(6);
        $form->number(self::LATER, self::LABEL . 'later')->param('min', 0)->param('max', self::MOST_DAYS)->help(self::LABEL . 'later_info')->colspan(6);
        $form->switch(self::GIFT_CARD, self::LABEL . 'gift_card')->help(self::LABEL . 'gift_card_info')->colspan(12);
    }

    #[\Override]
    public function fields(): array
    {
        return [new ItemField(self::TAX, self::LABEL . 'tax', 'tax_category'), new ItemField(self::SUPPLY, self::LABEL . 'supply', 'supply'), new ItemField(self::WITHDRAWAL, self::LABEL . 'withdrawal', 'withdrawal'), new ItemField(self::LATER, self::LABEL . 'later', 'later_days'), new ItemField(self::GIFT_CARD, self::LABEL . 'gift_card', 'gift_card')];
    }

    #[\Override]
    public function read(string $productId, array $itemIds, string $locale): array
    {
        return array_map(static fn (Terms $terms): array => [
            self::TAX => $terms->getTaxCategory()?->value,
            self::SUPPLY => $terms->getSupplyKind()?->value,
            self::WITHDRAWAL => $terms->getWithdrawal()?->value,
            self::LATER => $terms->getLaterDays(),
            self::GIFT_CARD => $terms->isGiftCard(),
        ], $this->terms->ofProduct($productId));
    }

    #[\Override]
    public function write(string $productId, string $itemId, array $data, string $locale): void
    {
        $terms = $this->terms->ofProduct($productId)[$itemId] ?? null;
        if ($terms === null) {
            if (array_filter($data, static fn (mixed $value): bool => ! \in_array($value, [null, '', false], true)) === []) {
                return;
            }
            $terms = new Terms($itemId, $productId);
            $this->terms->add($terms);
        }
        foreach ([
            self::TAX => static fn (mixed $value) => $terms->tax(self::chosen(self::TAX, $value, TaxCategory::cases())),
            self::SUPPLY => static fn (mixed $value) => $terms->supply(self::chosen(self::SUPPLY, $value, SaleTerms::kinds())),
            self::WITHDRAWAL => static fn (mixed $value) => $terms->withdraw(self::chosen(self::WITHDRAWAL, $value, WithdrawalRight::cases())),
            self::LATER => static fn (mixed $value) => $terms->deliverLater(self::days($value)),
            self::GIFT_CARD => static fn (mixed $value) => $terms->sellAsGiftCard(filter_var($value, \FILTER_VALIDATE_BOOL)),
        ] as $field => $write) {
            if (\array_key_exists($field, $data)) {
                $write($data[$field]);
            }
        }
    }

    /**
     * @throws CatalogRuleViolation
     */
    private static function days(mixed $value): ?int
    {
        $text = \is_scalar($value) ? trim((string) $value) : '';
        if ($text === '') {
            return null;
        }
        $days = filter_var($text, \FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 0,
                'max_range' => self::MOST_DAYS,
            ],
        ]);

        return \is_int($days) ? $days : throw CatalogRuleViolation::at(self::LATER, 'yiggle_hive.shop.terms.later_invalid', [
            '{value}' => $text,
        ]);
    }

    /**
     * @template T of TaxCategory|SupplyKind|WithdrawalRight
     *
     * @param list<T> $allowed
     *
     * @return T|null
     *
     * @throws CatalogRuleViolation
     */
    private static function chosen(string $field, mixed $value, array $allowed): TaxCategory|SupplyKind|WithdrawalRight|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        return array_find($allowed, static fn (TaxCategory|SupplyKind|WithdrawalRight $case): bool => $case->value === $value) ?? throw CatalogRuleViolation::at($field, 'yiggle_hive.shop.terms.unknown', [
            '{value}' => \is_scalar($value) ? (string) $value : '',
            '{values}' => implode(', ', array_map(static fn (TaxCategory|SupplyKind|WithdrawalRight $case): string => $case->value, $allowed)),
        ]);
    }
}
