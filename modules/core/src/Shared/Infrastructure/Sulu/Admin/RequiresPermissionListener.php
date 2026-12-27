<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * Checks the permissions an admin action declares with `#[RequiresPermission]`. Sulu does not let a permission imply
 * viewing, so viewing the context is always checked too.
 *
 * @internal
 */
#[AsEventListener(event: ControllerEvent::class)]
final readonly class RequiresPermissionListener
{
    public function __construct(
        private SecurityCheckerInterface $securityChecker,
    ) {
    }

    public function __invoke(ControllerEvent $event): void
    {
        foreach ($event->getAttributes(RequiresPermission::class) as $required) {
            $this->securityChecker->checkPermission($required->context, PermissionTypes::VIEW);
            $this->securityChecker->checkPermission($required->context, $required->permission);
        }
    }
}
