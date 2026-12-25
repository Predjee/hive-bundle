<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;

/**
 * @internal
 */
final readonly class ContactGroupPeopleList implements AdminListInterface
{
    #[\Override]
    public static function key(): string
    {
        return CrmAdminKeys::RESOURCE_KEY_GROUP_PEOPLE;
    }

    #[\Override]
    public function build(AdminListBuilder $list): void
    {
        $list->column('name', 'yiggle_hive.crm.group.people.name')->alwaysVisible()->notSortable();
        $list->column('email', 'yiggle_hive.crm.group.people.email')->alwaysVisible()->notSortable();
        $list->column('mayBeMailed', 'yiggle_hive.crm.group.people.may_be_mailed')->alwaysVisible()->notSortable()->type('bool')->shrink();
    }
}
