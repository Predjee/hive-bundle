<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Discount\Application\DiscountResolver;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLine;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineOrigin;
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
     */
    public function addTo(ReceiptLines $receipt, FormInterface $form, array $answers): void
    {
        $discount = $this->discounts->resolve($form, $answers);
        $totalMinor = $receipt->totalMinor();
        $discountMinor = $discount?->amountFor($totalMinor) ?? 0;
        if ($discount === null || $discountMinor <= 0) {
            return;
        }

        $label = $this->translator?->trans('yiggle_hive.commerce.receipt.discount', [
            '%code%' => $discount->code,
        ], 'yiggle_hive') ?? 'Discount ' . $discount->code;
        $receipt->add(new ReceiptLine($label, -$discountMinor, vatParts: DiscountVat::parts($receipt->lines(), $discountMinor, $totalMinor), origin: new ReceiptLineOrigin(discountCode: $discount->code)));
    }
}
