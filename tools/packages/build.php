<?php

declare(strict_types=1);

/*
 * Writes every part of the bundle as a composer package: php tools/packages/build.php [directory, else var/packages]
 */

use Yiggle\Hive\Tests\Support\Packages\PackageBuilder;
use Yiggle\Hive\Tests\Support\Packages\PackageManifests;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';

$target = $argv[1] ?? $root . '/var/packages';
foreach (new PackageBuilder($root, PackageManifests::in($root))->build($target) as $name) {
    echo $name, "\n";
}
