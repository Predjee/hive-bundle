<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Discount\Application\DiscountResolver;
use Yiggle\Hive\Discount\Domain\Model\AppliedDiscount;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLine;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineOrigin;
use Yiggle\Hive\Form\Domain\Receipt\UnmetDiscountMinimum;
use Yiggle\Hive\Form\Domain\Vat\DiscountVat;

/**
 * The discount line of a receipt, split over its VAT rates in proportion to the lines it lowers.
 *
 * @internal
 */
final readonly class ReceiptDiscount
{
    public function __construct(
        private DiscountResolver $discounts = new DiscountResolver(),
        private ?TranslatorInterface $translator = null,
    ) {
    }

    /**
     * @param array<string, mixed> $answers
     *
     * @return UnmetDiscountMinimum|null when the code needs a larger order, and so adds nothing
     */
    public function addTo(ReceiptLines $receipt, FormInterface $form, array $answers): ?UnmetDiscountMinimum
    {
        $discount = $this->discounts->resolve($form, $answers);
        if ($discount === null) {
            return null;
        }
        $ordered = array_values(array_filter($receipt->lines(), static fn (ReceiptLine $line): bool => ! $line->surcharge));
        if (! $discount->conditions->areMetBy(self::sum($ordered))) {
            return new UnmetDiscountMinimum($discount->code, $discount->conditions->minimumMinor, self::sum($ordered));
        }
        $this->addLine($receipt, $discount, $discount->conditions->coversSurcharges ? $receipt->lines() : $ordered);

        return null;
    }

    /**
     * @param list<ReceiptLine> $covered
     */
    private function addLine(ReceiptLines $receipt, AppliedDiscount $discount, array $covered): void
    {
        $coveredMinor = self::sum($covered);
        $discountMinor = $discount->amountFor($coveredMinor);
        if ($discountMinor <= 0) {
            return;
        }

        $label = $this->translator?->trans('yiggle_hive.commerce.receipt.discount', [
            '%code%' => $discount->code,
        ], 'yiggle_hive') ?? 'Discount ' . $discount->code;
        $receipt->add(new ReceiptLine($label, -$discountMinor, vatParts: DiscountVat::parts($covered, $discountMinor, $coveredMinor), origin: new ReceiptLineOrigin(discountCode: $discount->code)));
    }

    /**
     * @param list<ReceiptLine> $lines
     */
    private static function sum(array $lines): int
    {
        return array_sum(array_map(static fn (ReceiptLine $line): int => $line->amountMinor, $lines));
    }
}
