<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk;

use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsField;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsFields;

/**
 * An operation's part of the *Change products* form.
 *
 * @api
 */
final class BulkFields
{
    public const string PROPERTY_CHOICES = 'yiggle_hive.catalog.property_choices';

    private ?string $valuesFor = null;

    public function __construct(
        private readonly SettingsFields $fields,
    ) {
    }

    /**
     * For ordinary fields: text, switches, choices.
     */
    public function fields(): SettingsFields
    {
        return $this->fields;
    }

    /**
     * A choice of one property, shown as "Tab › Property"; its value is the property's code.
     */
    public function property(string $name, string $label): SettingsField
    {
        return $this->fields->singleSelect($name, $label)->choicesFrom(self::PROPERTY_CHOICES);
    }

    /**
     * Below the form, the field the product form has for each property's value, shown when the property is chosen
     * in `$propertyField`; BulkInput::value() reads the value entered.
     */
    public function valuesOf(string $propertyField): void
    {
        $this->valuesFor = $propertyField;
    }

    public function valuesFor(): ?string
    {
        return $this->valuesFor;
    }
}
