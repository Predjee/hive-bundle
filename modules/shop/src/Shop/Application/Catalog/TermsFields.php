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
use Yiggle\Hive\Shop\Domain\TextQuestion;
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

    public const string TEXT = 'shopTextLabel';

    public const string TEXT_LENGTH = 'shopTextLength';

    public const string TEXT_REQUIRED = 'shopTextRequired';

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
        $form->text(self::TEXT, self::LABEL . 'text')->help(self::LABEL . 'text_info')->colspan(12);
        $form->number(self::TEXT_LENGTH, self::LABEL . 'text_length')->param('min', 1)->param('max', TextQuestion::MAX_LENGTH)->help(self::LABEL . 'text_length_info')->colspan(6)->visibleIf('!!' . self::TEXT);
        $form->switch(self::TEXT_REQUIRED, self::LABEL . 'text_required')->colspan(6)->visibleIf('!!' . self::TEXT);
    }

    #[\Override]
    public function fields(): array
    {
        return [new ItemField(self::TAX, self::LABEL . 'tax', 'tax_category'), new ItemField(self::SUPPLY, self::LABEL . 'supply', 'supply'), new ItemField(self::WITHDRAWAL, self::LABEL . 'withdrawal', 'withdrawal'), new ItemField(self::LATER, self::LABEL . 'later', 'later_days'), new ItemField(self::GIFT_CARD, self::LABEL . 'gift_card', 'gift_card'), new ItemField(self::TEXT, self::LABEL . 'text', 'text_label'), new ItemField(self::TEXT_LENGTH, self::LABEL . 'text_length', 'text_length'), new ItemField(self::TEXT_REQUIRED, self::LABEL . 'text_required', 'text_required')];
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
            self::TEXT => $terms->getTextLabels()[$locale] ?? null,
            self::TEXT_LENGTH => $terms->getTextLength(),
            self::TEXT_REQUIRED => $terms->isTextRequired(),
        ], $this->terms->ofProduct($productId));
    }

    #[\Override]
    public function write(string $productId, string $itemId, array $data, string $locale): void
    {
        $terms = $this->terms->ofProduct($productId)[$itemId] ?? $this->start($productId, $itemId, $data);
        if ($terms === null) {
            return;
        }
        foreach ([
            self::TAX => static fn (mixed $value) => $terms->tax(self::chosen(self::TAX, $value, TaxCategory::cases())),
            self::SUPPLY => static fn (mixed $value) => $terms->supply(self::chosen(self::SUPPLY, $value, SaleTerms::kinds())),
            self::WITHDRAWAL => static fn (mixed $value) => $terms->withdraw(self::chosen(self::WITHDRAWAL, $value, WithdrawalRight::cases())),
            self::LATER => static fn (mixed $value) => $terms->deliverLater(self::number(self::LATER, $value, 0, self::MOST_DAYS, 'later_invalid')),
            self::GIFT_CARD => static fn (mixed $value) => $terms->sellAsGiftCard(filter_var($value, \FILTER_VALIDATE_BOOL)),
            self::TEXT => static fn (mixed $value) => $terms->askForText($locale, \is_scalar($value) ? trim((string) $value) : ''),
            self::TEXT_LENGTH => static fn (mixed $value) => $terms->limitText(self::number(self::TEXT_LENGTH, $value, 1, TextQuestion::MAX_LENGTH, 'text_length_invalid')),
            self::TEXT_REQUIRED => static fn (mixed $value) => $terms->requireText(filter_var($value, \FILTER_VALIDATE_BOOL)),
        ] as $field => $write) {
            if (\array_key_exists($field, $data)) {
                $write($data[$field]);
            }
        }
    }

    /**
     * Null when nothing was filled in.
     *
     * @param array<string, mixed> $data
     */
    private function start(string $productId, string $itemId, array $data): ?Terms
    {
        if (! array_any($data, static fn (mixed $value): bool => ! \in_array($value, [null, '', false], true))) {
            return null;
        }
        $terms = new Terms($itemId, $productId);
        $this->terms->add($terms);

        return $terms;
    }

    /**
     * @throws CatalogRuleViolation
     */
    private static function number(string $field, mixed $value, int $least, int $most, string $refusal): ?int
    {
        $text = \is_scalar($value) ? trim((string) $value) : '';
        if ($text === '') {
            return null;
        }
        $number = filter_var($text, \FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => $least,
                'max_range' => $most,
            ],
        ]);

        return \is_int($number) ? $number : throw CatalogRuleViolation::at($field, self::LABEL . $refusal, [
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
