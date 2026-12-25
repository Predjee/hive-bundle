<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;

/**
 * The properties that can carry one role, such as the picture: only those of a kind the role takes. One service per
 * role, named by serviceId().
 *
 * @internal
 */
final readonly class RoleValuesProvider
{
    public function __construct(
        private PropertyValuesProvider $properties,
        private AttributeRole $role,
    ) {
    }

    public static function serviceId(AttributeRole $role): string
    {
        return 'yiggle_hive.catalog.role_values.' . $role->value;
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        return $this->properties->ofKinds($this->role->types());
    }
}
