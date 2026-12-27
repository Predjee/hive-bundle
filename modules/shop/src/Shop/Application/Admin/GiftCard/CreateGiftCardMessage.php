<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\GiftCard;

/**
 * The handler returns the new gift card.
 *
 * @internal
 */
final readonly class CreateGiftCardMessage
{
    /**
     * @param string $site   scheme and host, for the mail
     * @param string $locale of the mail
     */
    public function __construct(
        public GiftCardInput $input,
        public string $site,
        public string $locale,
    ) {
    }
}
