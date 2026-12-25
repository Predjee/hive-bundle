<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin\Input;

use Yiggle\Hive\Discount\Domain\Model\DiscountType;

/**
 * What a single code and a series both set; `DiscountTerms` checks the value and the dates against each other.
 *
 * @internal
 */
final class DiscountTermsInput
{
    public ?DiscountType $type = null;

    /**
     * A percentage or an amount in the currency, as the editor entered it.
     */
    public string|int|float|null $value = null;

    /**
     * The amount in the currency from which the discount counts.
     */
    public string|int|float|null $minimum = null;

    public ?bool $skipsSurcharges = null;

    public ?string $validFrom = null;

    public ?string $validUntil = null;

    /**
     * @var array<mixed>|null
     */
    public ?array $forms = null;

    public ?bool $active = null;

    /**
     * @return list<string>
     */
    public function forms(): array
    {
        return array_values(array_filter($this->forms ?? [], static fn (mixed $form): bool => \is_string($form) && $form !== ''));
    }

    /**
     * A new discount is active unless the editor says otherwise.
     */
    public function isActive(): bool
    {
        return $this->active !== false;
    }
}
