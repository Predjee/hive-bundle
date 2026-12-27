<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

/**
 * @internal
 */
final class SettingsScreenDenied extends \RuntimeException
{
    public static function forScreen(string $screen): self
    {
        return new self(\sprintf('You may not view the screen "%s".', $screen));
    }
}
