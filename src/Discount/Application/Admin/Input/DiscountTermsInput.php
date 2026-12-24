<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin\Input;

use Yiggle\Hive\Discount\Domain\Model\DiscountType;

/**
 * What a single code and a series both set; `DiscountTerms` checks the value and the dates against each other.
 *
 * @internal
 */
abstract readonly class DiscountTermsInput
{
    /**
     * @param string|int|float|null $value a percentage or an amount in the currency, as the editor entered it
     * @param array<mixed>|null $forms
     */
    public function __construct(
        public ?DiscountType $type = null,
        public string|int|float|null $value = null,
        public ?string $validFrom = null,
        public ?string $validUntil = null,
        public ?array $forms = null,
        public ?bool $active = null,
    ) {
    }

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
