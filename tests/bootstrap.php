<?php

declare(strict_types=1);

use Symfony\Component\Filesystem\Filesystem;
use Yiggle\Hive\Tests\Support\Shared\ParallelProcess;

require dirname(__DIR__) . '/vendor/autoload.php';

// Before anything asks for the temporary directory.
ParallelProcess::separate();

// The test kernel runs without debug, so its container and Twig cache never notice source changes.
new Filesystem()->remove(sys_get_temp_dir() . '/hive_bundle/cache');
