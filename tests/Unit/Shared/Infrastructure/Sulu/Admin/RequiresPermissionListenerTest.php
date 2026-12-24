<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Sulu\Admin;

use PHPUnit\Framework\TestCase;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RequiresPermissionListener;

final class RequiresPermissionListenerTest extends TestCase
{
    public function testItChecksViewAndTheDeclaredPermissionOfTheClassAndTheAction(): void
    {
        $checker = new RecordingSecurityChecker();

        new RequiresPermissionListener($checker)($this->event([new GuardedController(), 'remove']));

        self::assertSame([
            ['class.context', PermissionTypes::VIEW],
            ['class.context', PermissionTypes::VIEW],
            ['action.context', PermissionTypes::VIEW],
            ['action.context', PermissionTypes::DELETE],
        ], $checker->checked);
    }

    public function testARefusedPermissionStopsTheAction(): void
    {
        $checker = new RecordingSecurityChecker(denied: PermissionTypes::DELETE);

        $this->expectException(AccessDeniedException::class);

        new RequiresPermissionListener($checker)($this->event([new GuardedController(), 'remove']));
    }

    public function testAControllerWithoutTheAttributeIsNotChecked(): void
    {
        $checker = new RecordingSecurityChecker();

        new RequiresPermissionListener($checker)($this->event(static fn (): null => null));

        self::assertSame([], $checker->checked);
    }

    private function event(callable $controller): ControllerEvent
    {
        return new ControllerEvent($this->createStub(HttpKernelInterface::class), $controller, new Request(), HttpKernelInterface::MAIN_REQUEST);
    }
}

#[RequiresPermission('class.context', PermissionTypes::VIEW)]
final class GuardedController
{
    #[RequiresPermission('action.context', PermissionTypes::DELETE)]
    public function remove(): void
    {
    }
}

final class RecordingSecurityChecker implements SecurityCheckerInterface
{
    /**
     * @var list<array{string, string}>
     */
    public array $checked = [];

    public function __construct(
        private readonly ?string $denied = null,
    ) {
    }

    #[\Override]
    public function checkPermission(mixed $subject, mixed $permission)
    {
        $this->checked[] = [\is_string($subject) ? $subject : '', \is_string($permission) ? $permission : ''];
        if ($permission === $this->denied) {
            throw new AccessDeniedException();
        }

        return true;
    }

    #[\Override]
    public function hasPermission(mixed $subject, mixed $permission)
    {
        return $permission !== $this->denied;
    }
}
