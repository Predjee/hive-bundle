<?php

declare(strict_types=1);

/*
 * Writes the composer.json, README.md and LICENSE of every package after what its code uses: php tools/packages/update.php
 */

use Yiggle\Hive\Tests\Support\Packages\PackageManifests;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';

foreach (PackageManifests::in($root)->files() as $file => $contents) {
    if (! is_file($file) || file_get_contents($file) !== $contents) {
        file_put_contents($file, $contents);
        echo substr($file, strlen($root) + 1), "\n";
    }
}
