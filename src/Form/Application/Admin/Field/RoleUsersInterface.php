<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Field;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;

/**
 * Who does something with the details a field holds; editors are offered only roles somebody uses.
 *
 * @internal
 */
#[AutoconfigureTag]
interface RoleUsersInterface
{
    /**
     * @return list<FieldRole>
     */
    public function roles(): array;
}
