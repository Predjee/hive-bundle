<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard;

use Yiggle\Hive\Shop\Domain\Model\GiftCard;

/**
 * @internal
 */
interface GiftCardMailerInterface
{
    /**
     * @param non-empty-list<GiftCard> $cards
     * @param string                   $site  scheme and host
     */
    public function send(string $email, array $cards, string $site, string $locale): void;
}
