<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\GiftCard;

/**
 * The handler returns the changed gift card.
 *
 * @internal
 */
final readonly class ModifyGiftCardMessage
{
    public function __construct(
        public string $id,
        public GiftCardInput $input,
    ) {
    }
}
