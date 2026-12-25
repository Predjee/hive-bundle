<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

/**
 * One field of an ItemFieldsInterface: its name in the form, its label, and its column in import and export files.
 *
 * @api
 */
final readonly class ItemField
{
    /**
     * @param string      $label  translation key (domain `admin`)
     * @param string|null $column the column's header, null to leave the field out of files
     */
    public function __construct(
        public string $name,
        public string $label,
        public ?string $column = null,
    ) {
    }
}
