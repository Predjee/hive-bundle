<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

/**
 * Makes a field required only while another field has a value, such as the fields of one choice among several: a
 * field that is hidden then does not block saving. Sulu's own `required` holds whatever is shown.
 *
 * @api
 */
final class RequiredIf
{
    public const string OPTION = 'hive_required_if';

    private function __construct()
    {
    }

    public static function on(SettingsField $field, string $other, string $value): SettingsField
    {
        return $field->param(self::OPTION, $other . '=' . $value);
    }
}
