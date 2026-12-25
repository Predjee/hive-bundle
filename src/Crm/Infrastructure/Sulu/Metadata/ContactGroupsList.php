<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;

/**
 * @internal
 */
final readonly class ContactGroupsList implements AdminListInterface
{
    #[\Override]
    public static function key(): string
    {
        return CrmAdminKeys::RESOURCE_KEY_GROUPS;
    }

    #[\Override]
    public function build(AdminListBuilder $list): void
    {
        $list->column('name', 'yiggle_hive.crm.group.name')->alwaysVisible()->notSortable();
        $list->column('people', 'yiggle_hive.crm.group.people.now')->alwaysVisible()->notSortable();
    }
}
