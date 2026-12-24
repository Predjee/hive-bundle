<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;
use Yiggle\Hive\Discount\Domain\Model\DiscountType;

/**
 * A single code; a code of a series only takes `active`.
 *
 * @internal
 */
final readonly class DiscountCodeInput extends DiscountTermsInput
{
    /**
     * @param array<mixed>|null $forms
     */
    public function __construct(
        public ?string $code = null,
        #[Assert\Positive(message: 'yiggle_hive.commerce.discount_codes.invalid_max_uses')]
        public ?int $maxUses = null,
        ?DiscountType $type = null,
        string|int|float|null $value = null,
        ?string $validFrom = null,
        ?string $validUntil = null,
        ?array $forms = null,
        ?bool $active = null,
    ) {
        parent::__construct($type, $value, $validFrom, $validUntil, $forms, $active);
    }
}
