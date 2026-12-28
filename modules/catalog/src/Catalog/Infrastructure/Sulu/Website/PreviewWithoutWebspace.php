<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Website;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

/**
 * An editor of products who may see no pages has no website to choose, and Sulu then asks for a preview of none and fails.
 *
 * @internal
 */
final readonly class PreviewWithoutWebspace
{
    private const string WEBSPACE = 'webspaceKey';

    public function __construct(
        private WebspaceOfLink $webspaces,
    ) {
    }

    #[AsEventListener]
    public function choose(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        if (! str_starts_with((string) $request->attributes->get('_route'), 'sulu_preview.') || ! str_starts_with($request->query->getString('provider'), 'hive_') || $request->query->getString(self::WEBSPACE) !== '') {
            return;
        }
        $request->query->set(self::WEBSPACE, $this->webspaces->key($request->query->getString('locale')));
    }
}
