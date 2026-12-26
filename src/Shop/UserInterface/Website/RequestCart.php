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

    /**
     * The language in the address of a page of the shop; the address of the form it holds has none, so the page leaves it in a cookie.
     */
    #[\Override]
    public function locale(): ?string
    {
        $request = $this->requests->getMainRequest();
        $route = $request?->attributes->get('_route_params');
        $locale = \is_array($route) ? $route['_locale'] ?? null : null;

        return \is_string($locale) ? $locale : ($request === null ? null : $this->cookie->locale($request));
    }
}
