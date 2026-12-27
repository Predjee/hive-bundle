<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Rights;

use Sulu\Bundle\AdminBundle\Admin\AdminPool;
use Sulu\Bundle\SecurityBundle\Entity\Permission;
use Sulu\Component\Security\Authentication\RoleInterface;
use Sulu\Component\Security\Authentication\RoleRepositoryInterface;
use Sulu\Component\Security\Authorization\MaskConverterInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

/**
 * The rights of the bundle that is switched on, and which roles have them.
 *
 * @internal
 */
final readonly class HiveRights
{
    private const string SYSTEM = 'Sulu';

    public function __construct(
        #[Autowire(service: 'sulu_admin.admin_pool')]
        private ?AdminPool $admins,
        #[Autowire(service: 'sulu.repository.role')]
        private RoleRepositoryInterface $roles,
        #[Autowire(service: 'sulu_security.mask_converter')]
        private MaskConverterInterface $masks,
    ) {
    }

    /**
     * @return array<string, RoleInterface> the roles of the admin, by name
     */
    public function roles(): array
    {
        $roles = [];
        foreach ($this->roles->findAllRoles([
            'system' => self::SYSTEM,
        ]) as $role) {
            $roles[$role->getName()] = $role;
        }

        return $roles;
    }

    /**
     * False in the website's container.
     */
    public function hasAdmin(): bool
    {
        return $this->admins !== null;
    }

    /**
     * For people: `catalog.products`, as the user roles call it.
     *
     * @param list<string> $contexts
     */
    public static function named(array $contexts): string
    {
        return implode(', ', array_map(static fn (string $context): string => str_replace('yiggle.hive.', '', $context), $contexts));
    }

    /**
     * @return list<string> the security contexts no role has any right on
     */
    public function missing(): array
    {
        return array_values(array_diff(array_keys($this->contexts()), ...array_values(array_map(self::granted(...), $this->roles()))));
    }

    /**
     * Everything the role has no word on yet; what an administrator set stays.
     *
     * @return list<string> the security contexts it got
     */
    public function grantAll(RoleInterface $role): array
    {
        $new = array_diff_key($this->contexts(), array_flip(self::granted($role)));
        foreach ($new as $context => $types) {
            $permission = new Permission();
            $permission->setRole($role);
            $permission->setContext($context);
            $permission->setPermissions($this->masks->convertPermissionsToNumber(array_fill_keys($types, true)));
            $role->addPermission($permission);
        }

        return array_keys($new);
    }

    /**
     * @return array<string, list<PermissionTypes::*>> the kinds of right by security context
     */
    private function contexts(): array
    {
        /** @var array<string, array<string, array<string, list<PermissionTypes::*>>>> $all */
        $all = $this->admins?->getSecurityContexts() ?? [];

        return $all[self::SYSTEM][HiveAdminKeys::SECURITY_GROUP] ?? [];
    }

    /**
     * @return list<string>
     */
    private static function granted(RoleInterface $role): array
    {
        return array_values(array_map(static fn (Permission $permission): string => $permission->getContext(), [...$role->getPermissions()]));
    }
}
