<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

/**
 * Before a page of Hive shows what somebody kept, such as their account right after they logged in.
 *
 * @internal
 */
#[AsEventListener]
final readonly class TakeWishesAlong
{
    private const string PAGES = '/_hive/';

    public function __construct(
        private VisitorWishes $wishes,
    ) {
    }

    public function __invoke(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        if ($event->isMainRequest() && $request->isMethod('GET') && str_starts_with($request->getPathInfo(), self::PAGES)) {
            $this->wishes->takeAlong($request);
        }
    }
}
