<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Tax\Application\Admin\SellerTaxRateSchedule;
use Yiggle\Hive\Tax\Domain\Model\TaxRatePercentage;

/**
 * A VAT rate the administrator adds; whether its day and country are allowed is decided when it is added.
 *
 * @internal
 */
final readonly class AddTaxRateInput
{
    private const string ERROR = 'yiggle_hive.commerce.shop_settings.errors.';

    public function __construct(
        #[Assert\NotBlank(message: self::ERROR . 'tax_category', normalizer: 'trim')]
        #[Assert\Choice(callback: [self::class, 'categories'], message: self::ERROR . 'tax_category')]
        public string $category = '',
        public int|string $rate = '',
        #[Assert\NotBlank(message: self::ERROR . 'tax_rate_date', normalizer: 'trim')]
        #[Assert\Date(message: self::ERROR . 'tax_rate_date')]
        public string $validFrom = '',
        public ?string $country = null,
    ) {
    }

    /**
     * @return list<string>
     */
    public static function categories(): array
    {
        return array_map(static fn (TaxCategory $category): string => $category->value, SellerTaxRateSchedule::CATEGORIES);
    }

    #[Assert\Callback]
    public function validateRate(ExecutionContextInterface $context): void
    {
        if (TaxRatePercentage::toPpm($this->rate) === null) {
            $context->buildViolation(self::ERROR . 'tax_rate')->atPath('rate')->addViolation();
        }
    }

    public function taxCategory(): TaxCategory
    {
        return TaxCategory::from($this->category);
    }

    public function ratePpm(): int
    {
        return TaxRatePercentage::toPpm($this->rate) ?? throw new \LogicException('The rate is validated before it is read.');
    }

    public function day(): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromFormat('!Y-m-d', $this->validFrom) ?: throw new \LogicException('The day is validated before it is read.');
    }
}
