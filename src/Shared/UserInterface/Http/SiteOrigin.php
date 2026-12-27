<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RequestContext;

/**
 * Scheme and host for a link in a mail. The host of a request is what the sender made of it, and a link with a key in it opens something of
 * somebody, so it is only used when Symfony checked it or it is the site's own.
 *
 * @internal
 */
final readonly class SiteOrigin
{
    private string $own;

    public function __construct(
        #[Autowire(param: 'router.request_context.base_url')]
        string $defaultUri,
    ) {
        $context = RequestContext::fromUri($defaultUri);
        $port = $context->getScheme() === 'https' ? $context->getHttpsPort() : $context->getHttpPort();
        $this->own = $context->getScheme() . '://' . $context->getHost() . (\in_array($port, [80, 443], true) ? '' : ':' . $port);
    }

    public function of(Request $request): string
    {
        return Request::getTrustedHosts() === [] ? $this->own : $request->getSchemeAndHttpHost();
    }
}
