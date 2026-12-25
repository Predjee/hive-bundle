<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Pricing;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Discount\Application\DiscountResolver;
use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\OrderLineSourceRegistry;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Pricing\Application\FieldType\FieldPriceRegistry;
use Yiggle\Hive\Pricing\Application\PriceCalculator;
use Yiggle\Hive\Pricing\Application\ReceiptDiscount;
use Yiggle\Hive\Pricing\Application\ReceiptTaxes;
use Yiggle\Hive\Pricing\Application\SaleSources;
use Yiggle\Hive\Tax\Application\FormSales;
use Yiggle\Hive\Tax\Application\Regime\TaxQuoter;

/**
 * Builds the calculator with its collaborators, as the container does.
 */
final class PriceCalculators
{
    public static function build(
        FieldPriceRegistry $prices,
        ConditionEvaluatorInterface $conditionEvaluator,
        DiscountResolver $discounts = new DiscountResolver(),
        ?TranslatorInterface $translator = null,
        ?FormPaymentSettingsRepositoryInterface $paymentSettings = null,
        TaxQuoter $taxes = new TaxQuoter(),
        ?FormSales $sales = null,
        OrderLineSourceRegistry $lineSources = new OrderLineSourceRegistry(),
    ): PriceCalculator {
        return new PriceCalculator(
            $prices,
            $conditionEvaluator,
            new ReceiptTaxes($taxes, sales: $sales),
            new ReceiptDiscount($discounts, $translator),
            $paymentSettings,
            new SaleSources($lineSources),
        );
    }
}
