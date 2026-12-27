<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\UserInterface\Http;

use Doctrine\DBAL\Driver\AbstractException;
use Doctrine\DBAL\Exception\DriverException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Yiggle\Hive\Shared\UserInterface\Http\ValueDoesNotFit;
use Yiggle\Hive\Shared\UserInterface\Http\ValueDoesNotFitListener;

final class ValueDoesNotFitListenerTest extends TestCase
{
    #[TestWith(['22003', '/admin/api/hive/shop/delivery-methods', true])]
    #[TestWith(['22001', '/admin/api/hive/forms', true])]
    #[TestWith(['23000', '/admin/api/hive/forms', false])]
    #[TestWith(['22003', '/en/contact', false])]
    public function testWhatIsTooLargeForItsColumnIsRefused(string $state, string $path, bool $isRefused): void
    {
        $driver = new DriverException(new class('Out of range', $state, 1264) extends AbstractException {
        }, null);
        $event = new ExceptionEvent(self::createStub(HttpKernelInterface::class), Request::create($path, 'POST'), HttpKernelInterface::MAIN_REQUEST, new \RuntimeException('Handling failed.', previous: $driver));

        new ValueDoesNotFitListener()($event);

        self::assertSame($isRefused, $event->getThrowable() instanceof ValueDoesNotFit);
    }
}
