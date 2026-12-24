<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Yiggle\Hive\Rector\FormSubmissionSettingsGetterRector;

require_once __DIR__ . '/FormSubmissionSettingsGetterRector.php';

/*
 * Reads a form's submission settings from their value object, once, when upgrading from 0.8 to 0.9: add this set to
 * the host's rector.php with $rectorConfig->sets([__DIR__ . '/vendor/yiggle/hive-bundle/rector/upgrade-0.9.php']).
 * The setters need a choice of the host and are listed in UPGRADE.md.
 */
return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->rule(FormSubmissionSettingsGetterRector::class);
};
