<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;

/**
 * @internal
 */
final readonly class RequestCart implements CurrentCartInterface
{
    public function __construct(
        private RequestStack $requests,
        private CartCookie $cookie,
    ) {
    }

    #[\Override]
    public function token(): ?string
    {
        $request = $this->requests->getCurrentRequest();

        return $request === null ? null : $this->cookie->token($request);
    }
}
