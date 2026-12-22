<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * What every order of a form costs besides its priced fields, taxed like a price field.
 *
 * @api
 */
#[ORM\Embeddable]
final class FixedAmount
{
    #[ORM\Column(name: 'fixed_amount', type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $amount;

    public function __construct(
        ?string $amount = null,
        #[ORM\Column(name: 'fixed_tax_category', length: 20, nullable: true, enumType: TaxCategory::class)]
        private ?TaxCategory $taxCategory = null,
        #[ORM\Column(name: 'fixed_prices_exclude_tax', type: 'boolean', options: [
            'default' => false,
        ])]
        private bool $pricesExcludeTax = false,
    ) {
        $this->amount = self::normalised($amount);
    }

    /**
     * Two decimals ("10.50").
     */
    public function amount(): ?string
    {
        return $this->amount;
    }

    /**
     * Null carries no tax.
     */
    public function taxCategory(): ?TaxCategory
    {
        return $this->taxCategory;
    }

    public function pricesExcludeTax(): bool
    {
        return $this->pricesExcludeTax;
    }

    /**
     * Accepts a comma or a dot; an empty string clears the amount.
     */
    public function withAmount(?string $amount): self
    {
        return new self($amount, $this->taxCategory, $this->pricesExcludeTax);
    }

    public function withTax(?TaxCategory $taxCategory, bool $pricesExcludeTax): self
    {
        return new self($this->amount, $taxCategory, $pricesExcludeTax);
    }

    private static function normalised(?string $amount): ?string
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        $normalised = str_replace(',', '.', trim($amount));
        if (! is_numeric($normalised)) {
            throw new \InvalidArgumentException('fixedAmount must be numeric');
        }

        return number_format((float) $normalised, 2, '.', '');
    }
}
