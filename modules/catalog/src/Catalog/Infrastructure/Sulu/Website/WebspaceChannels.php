<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Website;

use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Sulu\Component\Webspace\Webspace;
use Yiggle\Hive\Catalog\Application\Channel\SalesChannelsInterface;

/**
 * Every webspace is a channel.
 *
 * @internal
 */
final readonly class WebspaceChannels implements SalesChannelsInterface
{
    public function __construct(
        private WebspaceManagerInterface $webspaces,
        private ?RequestAnalyzerInterface $request = null,
    ) {
    }

    #[\Override]
    public function all(): array
    {
        $channels = [];
        foreach ($this->webspaces->getWebspaceCollection()->getWebspaces() as $webspace) {
            if ($webspace instanceof Webspace) {
                $channels[$webspace->getKey()] = $webspace->getName();
            }
        }

        return $channels;
    }

    #[\Override]
    public function current(): ?string
    {
        return $this->request?->getWebspace()?->getKey();
    }
}
