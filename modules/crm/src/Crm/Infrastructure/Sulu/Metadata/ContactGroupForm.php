<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\Groups\GroupMembers;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;

/**
 * The name, and a section per condition.
 *
 * @internal
 */
final readonly class ContactGroupForm implements AdminFormInterface
{
    public function __construct(
        private GroupMembers $members,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return CrmAdminKeys::RESOURCE_KEY_GROUPS;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->text('name', 'yiggle_hive.crm.group.name')->required()->help('yiggle_hive.crm.group.name_info');
        foreach ($this->members->conditions() as $condition) {
            $condition->build($form->section(str_replace('.', '_', $condition::key())));
        }
    }
}
