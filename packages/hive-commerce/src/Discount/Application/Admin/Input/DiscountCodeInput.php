<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * A single code; its terms are a DiscountTermsInput, of which a code of a series only takes `active`.
 *
 * @internal
 */
final readonly class DiscountCodeInput
{
    public function __construct(
        public ?string $code = null,
        #[Assert\Positive(message: 'yiggle_hive.commerce.discount_codes.invalid_max_uses')]
        public ?int $maxUses = null,
    ) {
    }
}
