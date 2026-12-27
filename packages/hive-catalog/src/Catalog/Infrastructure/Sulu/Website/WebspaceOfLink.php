<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Website;

use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Sulu\Component\Webspace\Webspace;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RequestContext;

/**
 * The website a link belongs to. A visitor is on one; the queue, which mails about products, is on none, and Sulu then refuses to make the link.
 *
 * @internal
 */
final readonly class WebspaceOfLink
{
    private const string ATTRIBUTE = 'webspace';

    public function __construct(
        private RequestContext $context,
        private RequestStack $requests,
        private WebspaceManagerInterface $webspaces,
    ) {
    }

    /**
     * The visitor's website, else the first one in this language.
     */
    public function key(string $locale): ?string
    {
        $current = $this->context->getParameter(self::ATTRIBUTE) ?? $this->requests->getCurrentRequest()?->attributes->get(self::ATTRIBUTE);
        if (\is_string($current)) {
            return $current;
        }
        $webspaces = array_filter([...$this->webspaces->getWebspaceCollection()->getWebspaces()], static fn (mixed $webspace): bool => $webspace instanceof Webspace);

        return (array_find($webspaces, static fn (Webspace $webspace): bool => $webspace->getLocalization($locale) !== null) ?? array_first($webspaces))?->getKey();
    }
}
