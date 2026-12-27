<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Mails need the whole address.
 *
 * @internal
 */
final readonly class ReturnSite
{
    public function __construct(
        private UrlGeneratorInterface $urls,
    ) {
    }

    /**
     * Scheme and host.
     */
    public function address(string $locale): string
    {
        return (string) preg_replace('~^(https?://[^/]+).*$~s', '$1', $this->urls->generate(ReturnLink::START, [
            '_locale' => $locale,
        ], UrlGeneratorInterface::ABSOLUTE_URL));
    }
}
