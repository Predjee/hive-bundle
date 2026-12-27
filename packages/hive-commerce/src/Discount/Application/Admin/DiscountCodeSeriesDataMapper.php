<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Discount\Application\Admin\Input\DiscountCodeSeriesInput;
use Yiggle\Hive\Discount\Application\Admin\Input\DiscountTermsInput;
use Yiggle\Hive\Discount\Domain\DiscountCodeGenerator;
use Yiggle\Hive\Discount\Domain\Model\DiscountCodeSeries;
use Yiggle\Hive\Shared\Application\Money\SiteCurrency;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * @internal
 */
final readonly class DiscountCodeSeriesDataMapper
{
    public function __construct(
        private ChosenForms $forms,
        #[Autowire(param: 'yiggle_hive.commerce.discount_codes.max_codes_per_run')]
        private int $maxCodesPerRun = 10000,
        private SiteClock $clock = new SiteClock(),
        private SiteCurrency $site = new SiteCurrency(),
    ) {
    }

    /**
     * @throws InvalidDiscountCode
     */
    public function apply(DiscountCodeSeries $series, DiscountCodeSeriesInput $input, DiscountTermsInput $termsInput): void
    {
        $terms = DiscountTerms::fromInput($termsInput, $this->clock, $this->site->currency);
        $series->rename(trim($input->name ?? ''))
            ->changeType($terms->type)
            ->changeValue($terms->value)
            ->changeConditions($terms->conditions)
            ->changeValidity($terms->validFrom, $terms->validUntil)
            ->restrictToForms($this->forms->of($terms->forms))
        ;
        $termsInput->isActive() ? $series->activate() : $series->deactivate();
    }

    /**
     * Chosen once when the series is created.
     *
     * @throws InvalidDiscountCode
     */
    public function applyCodeFormat(DiscountCodeSeries $series, DiscountCodeSeriesInput $input): void
    {
        try {
            $series->changeCodeFormat($input->prefix ?? '', $input->codeLength ?? DiscountCodeGenerator::DEFAULT_LENGTH);
        } catch (\InvalidArgumentException) {
            throw InvalidDiscountCode::at('prefix', 'yiggle_hive.commerce.discount_series.invalid_prefix');
        }
    }

    /**
     * Required when creating a series, optional when adding to one; the most a run may issue is configured.
     *
     * @throws InvalidDiscountCode
     */
    public function count(string $property, ?int $count, bool $required): int
    {
        if (! $required && ($count ?? 0) === 0) {
            return 0;
        }
        if ($count === null || $count < 1 || $count > $this->maxCodesPerRun) {
            throw InvalidDiscountCode::at($property, 'yiggle_hive.commerce.discount_series.invalid_count', [
                '{max}' => $this->maxCodesPerRun,
            ]);
        }

        return $count;
    }
}
