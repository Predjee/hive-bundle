<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Brand;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Brand\HouseStyleAccessInterface;

/**
 * @internal
 */
final readonly class SuluHouseStyleAccess implements HouseStyleAccessInterface
{
    public function __construct(
        private SecurityCheckerInterface $securityChecker,
    ) {
    }

    #[\Override]
    public function canOpen(): bool
    {
        return $this->securityChecker->hasPermission(BrandAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
    }
}
