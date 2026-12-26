<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Sulu\Rights;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\AdminPool;
use Sulu\Bundle\SecurityBundle\Entity\Permission;
use Sulu\Bundle\SecurityBundle\Entity\Role;
use Sulu\Component\Security\Authentication\RoleRepositoryInterface;
use Sulu\Component\Security\Authorization\MaskConverter;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Rights\HiveRights;

final class HiveRightsTest extends TestCase
{
    private Role $editors;

    protected function setUp(): void
    {
        $this->editors = new Role();
        $this->editors->setName('Editors');
    }

    public function testARoleGetsWhatItHasNoSettingForYet(): void
    {
        $forms = new Permission();
        $forms->setContext('yiggle.hive.forms');
        $forms->setPermissions(0);
        $this->editors->addPermission($forms);
        $rights = $this->rights();

        self::assertSame(['yiggle.hive.submissions'], $rights->missing());
        self::assertSame(['yiggle.hive.submissions'], $rights->grantAll($this->editors));

        $granted = [];
        foreach ($this->editors->getPermissions() as $permission) {
            $granted[$permission->getContext()] = $permission->getPermissions();
        }
        self::assertSame([
            'yiggle.hive.forms' => 0,
            'yiggle.hive.submissions' => 80,
        ], $granted, 'What an administrator took away stays away.');
        self::assertSame([], $rights->missing());
        self::assertSame([], $rights->grantAll($this->editors));
    }

    private function rights(): HiveRights
    {
        $roles = self::createStub(RoleRepositoryInterface::class);
        $roles->method('findAllRoles')->willReturn([$this->editors]);

        return new HiveRights(new AdminPool([new class() extends Admin {
            public function getSecurityContexts(): array
            {
                return [
                    'Sulu' => [
                        'Media' => [
                            'sulu.media' => ['view'],
                        ],
                        HiveAdminKeys::SECURITY_GROUP => [
                            'yiggle.hive.forms' => ['view'],
                            'yiggle.hive.submissions' => ['view', 'edit'],
                        ],
                    ],
                ];
            }
        }]), $roles, new MaskConverter([
            'view' => 64,
            'edit' => 16,
        ]));
    }
}
