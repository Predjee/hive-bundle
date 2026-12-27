<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Security;

/**
 * The permission an admin action needs on a security context, checked before the action runs. On a class it applies
 * to every action of the class; repeated, every one is needed.
 *
 * @internal
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final readonly class RequiresPermission
{
    public function __construct(
        public string $context,
        public string $permission,
    ) {
    }
}
