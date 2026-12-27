<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Yiggle\Hive\Form\Application\Admin\Field\RoleUsersInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;

/**
 * The details a contact is made of.
 *
 * @internal
 */
final readonly class ContactRoles implements RoleUsersInterface
{
    #[\Override]
    public function roles(): array
    {
        return array_values(array_filter(FieldRole::cases(), static fn (FieldRole $role): bool => $role->isForContacts()));
    }
}
