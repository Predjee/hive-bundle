<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;

/**
 * Before a page of Hive shows what somebody kept, such as their account right after they logged in.
 *
 * @internal
 */
#[AsEventListener]
final readonly class TakeWishesAlong
{
    public function __construct(
        private VisitorWishes $wishes,
    ) {
    }

    public function __invoke(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        if ($event->isMainRequest() && $request->isMethod('GET') && PageRoute::isOfHive($request)) {
            $this->wishes->takeAlong($request);
        }
    }
}
