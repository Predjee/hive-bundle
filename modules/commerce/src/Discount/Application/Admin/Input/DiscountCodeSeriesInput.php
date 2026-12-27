<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;
use Yiggle\Hive\Discount\Domain\DiscountCodeGenerator;

/**
 * A series beside its terms: its name, its code format and `count` only when it is created, `addCodes` when it is changed.
 *
 * @internal
 */
final readonly class DiscountCodeSeriesInput
{
    public const int MAX_NAME_LENGTH = 120;

    private const string INVALID_NAME = 'yiggle_hive.commerce.discount_series.invalid_name';

    public function __construct(
        #[Assert\NotBlank(message: self::INVALID_NAME, normalizer: 'trim')]
        #[Assert\Length(max: self::MAX_NAME_LENGTH, maxMessage: self::INVALID_NAME, normalizer: 'trim')]
        public ?string $name = null,
        public ?string $prefix = null,
        #[Assert\Range(notInRangeMessage: 'yiggle_hive.commerce.discount_series.invalid_length', min: DiscountCodeGenerator::MIN_LENGTH, max: DiscountCodeGenerator::MAX_LENGTH)]
        public ?int $codeLength = null,
        public ?int $count = null,
        public ?int $addCodes = null,
    ) {
    }
}
