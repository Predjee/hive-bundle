<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\GiftCard;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * @internal
 */
final readonly class GiftCardInput
{
    /**
     * @param string|null $amount only for a new one: what it is worth never changes
     * @param string|null $email  who gets it by mail
     */
    public function __construct(
        #[Assert\Length(max: 20)]
        public string|int|float|null $amount = null,
        #[Assert\Email]
        #[Assert\Length(max: 190)]
        public ?string $email = null,
        #[Assert\Length(max: 255)]
        public ?string $note = null,
        public ?string $validUntil = null,
        public ?bool $blocked = null,
    ) {
    }
}
