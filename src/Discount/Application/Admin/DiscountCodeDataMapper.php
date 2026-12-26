<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin;

use Yiggle\Hive\Discount\Application\Admin\Input\DiscountCodeInput;
use Yiggle\Hive\Discount\Application\Admin\Input\DiscountTermsInput;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeRepositoryInterface;
use Yiggle\Hive\Shared\Application\Money\SiteCurrency;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * @internal
 */
final readonly class DiscountCodeDataMapper
{
    public function __construct(
        private DiscountCodeRepositoryInterface $codes,
        private ChosenForms $forms,
        private SiteClock $clock = new SiteClock(),
        private SiteCurrency $site = new SiteCurrency(),
    ) {
    }

    /**
     * @throws InvalidDiscountCode
     */
    public function apply(DiscountCode $code, DiscountCodeInput $input, DiscountTermsInput $termsInput): void
    {
        // A code of a series takes everything from its series; it can only be switched off on its own.
        if ($code->getSeries() !== null) {
            $termsInput->isActive() ? $code->activate() : $code->deactivate();

            return;
        }

        $value = DiscountCode::normalize($input->code ?? '');
        if (preg_match('/^[A-Z0-9_-]{3,64}$/D', $value) !== 1) {
            throw InvalidDiscountCode::at('code', 'yiggle_hive.commerce.discount_codes.invalid_code');
        }
        $existing = $this->codes->findByCode($value);
        if ($existing !== null && $existing->getUuid() !== $code->getUuid()) {
            throw InvalidDiscountCode::at('code', 'yiggle_hive.commerce.discount_codes.duplicate_code');
        }

        $terms = DiscountTerms::fromInput($termsInput, $this->clock, $this->site->currency);
        $code->changeCode($value)
            ->changeType($terms->type)
            ->changeValue($terms->value)
            ->changeConditions($terms->conditions)
            ->changeValidity($terms->validFrom, $terms->validUntil)
            ->limitUses($input->maxUses)
            ->restrictToForms($this->forms->of($terms->forms))
        ;
        $termsInput->isActive() ? $code->activate() : $code->deactivate();
    }
}
