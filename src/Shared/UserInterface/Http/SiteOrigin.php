<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

/**
 * Scheme and host for a link in a mail. The host of a request is what the sender made of it, and a link with a key in it opens something of
 * somebody, so it is only used when Symfony checked it or it is the site's own.
 *
 * @internal
 */
final readonly class SiteOrigin
{
    public function __construct(
        #[Autowire(param: 'router.request_context.scheme')]
        private string $scheme,
        #[Autowire(param: 'router.request_context.host')]
        private string $host,
    ) {
    }

    public function of(Request $request): string
    {
        return Request::getTrustedHosts() !== [] || $request->getHost() === $this->host ? $request->getSchemeAndHttpHost() : $this->scheme . '://' . $this->host;
    }
}
