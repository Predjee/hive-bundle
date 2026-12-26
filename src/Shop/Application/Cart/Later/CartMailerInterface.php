<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart\Later;

use Yiggle\Hive\Shop\Domain\Model\Cart;

/**
 * @internal
 */
interface CartMailerInterface
{
    /**
     * @param string      $url         opens the cart in any browser
     * @param string|null $withdrawUrl of a reminder; null for a mail somebody asked for
     */
    public function mail(Cart $cart, string $email, string $site, string $locale, string $url, ?string $withdrawUrl = null): void;
}
