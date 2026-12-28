<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\UserInterface;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Yiggle\Hive\Shop\UserInterface\Website\LastOrderPage;
use Yiggle\Hive\Submission\Infrastructure\Session\SessionCompletionState;

final class LastOrderPageTest extends TestCase
{
    public function testItIsShownForHalfAnHour(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $session->start();
        $request = new Request();
        $request->setSession($session);
        $state = new SessionCompletionState(new RequestStack([$request]));
        $state->markCompleted('checkout');
        $clock = new MockClock();
        $page = new LastOrderPage($state, $clock);
        $show = static fn (): bool => $state->consume('checkout');

        self::assertTrue($page->shown($request, 'checkout', $show));
        $clock->sleep(1700);
        self::assertTrue($page->shown($request, 'checkout', $show));
        self::assertTrue($state->hasEnded('checkout'));
        $clock->sleep(200);
        $page->shown($request, 'checkout', $show);
        self::assertFalse($state->hasEnded('checkout'));
    }
}
